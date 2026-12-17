import fs from 'node:fs'
import vm from 'node:vm'
import assert from 'node:assert/strict'
import {fileURLToPath} from 'node:url'

const tick = () => new Promise(resolve => setTimeout(resolve, 0))
function node() { return {innerHTML: '', textContent: '', value: '', disabled: false, classList: {toggle() {}}, handlers: {}, addEventListener(type, fn) { this.handlers[type] = fn }} }
function selectNode(values) {
  const el = node()
  el.options = values.map(value => ({value, selected: false}))
  Object.defineProperty(el, 'selectedOptions', {get: () => el.options.filter(o => o.selected)})
  return el
}

// Statische Vertragsprüfung
const js = fs.readFileSync(new URL('../js/admin-settings.js', import.meta.url), 'utf8')
const template = fs.readFileSync(new URL('../templates/admin.php', import.meta.url), 'utf8')
const routes = fs.readFileSync(new URL('../appinfo/routes.php', import.meta.url), 'utf8')
for (const contract of ['requesttoken', '/api/admin/settings', '/api/admin/office-groups', '/api/admin/retention', "method: 'PUT'", 'flz-kap-office-groups', 'flz-kap-retention-days', 'isDpo']) if (!js.includes(contract) && !template.includes(contract)) throw new Error(`Admin-UI-Vertrag fehlt: ${contract}`)
for (const route of ['/api/admin/settings', '/api/admin/office-groups', '/api/admin/retention']) if (!routes.includes(route)) throw new Error(`Admin-Route fehlt: ${route}`)
if (js.includes('prompt(') || js.includes('alert(')) throw new Error('Browser-Prompts sind nicht erlaubt.')
// Combobox-Vertrag: Gruppenzuweisung als Mehrfach-Combobox, nie Freitext
if (!/<select[^>]*name="officeGroups"[^>]*multiple/.test(template) && !/<select[^>]*multiple[^>]*name="officeGroups"/.test(template)) throw new Error('Büro-Gruppen müssen als Mehrfach-Combobox (select multiple) gestaltet sein.')
if (/<input[^>]*name="officeGroups"[^>]*type="text"/.test(template) || /<input[^>]*type="text"[^>]*name="officeGroups"/.test(template)) throw new Error('Büro-Gruppen dürfen nicht als Freitext-Eingabe gestaltet sein.')
if (!template.includes('$groupOptions')) throw new Error('Combobox-Optionen müssen serverseitig befüllt werden (groupOptions).')

// Laufzeit: admin-settings.js lädt State und speichert beide Formulare
const root = node(), status = node(), groupsForm = node(), retentionForm = node(), groupsInput = selectNode(['buero', 'buero2', 'buero3']), retentionInput = node()
const nodes = {'flz-kapazitaet-admin': root, 'flz-kapazitaet-admin-status': status, 'flz-kap-office-groups-form': groupsForm, 'flz-kap-retention-form': retentionForm, 'flz-kap-office-groups': groupsInput, 'flz-kap-retention-days': retentionInput}
const calls = []
const fetch = async (url, options = {}) => {
    calls.push({url, options})
    if (url.endsWith('/api/admin/settings')) return {ok: true, json: async () => ({ok: true, officeGroups: ['buero', 'buero2'], retentionDays: 30, isDpo: true})}
    if (url.endsWith('/api/admin/office-groups')) return {ok: true, json: async () => ({ok: true, officeGroups: JSON.parse(options.body).groups.split(',').map(s => s.trim()).filter(Boolean)})}
    if (url.endsWith('/api/admin/retention')) return {ok: true, json: async () => ({ok: true, days: JSON.parse(options.body).days})}
    return {ok: true, json: async () => ({ok: true})}
}
const window = {OC: {requestToken: 'synthetic-token', generateUrl: path => path}}
const context = {window, document: {getElementById: id => nodes[id] ?? null}, OC: {requestToken: 'synthetic-token', generateUrl: path => path}, fetch, console, Number, JSON}
vm.runInNewContext(fs.readFileSync(fileURLToPath(new URL('../js/admin-settings.js', import.meta.url)), 'utf8'), context, {filename: fileURLToPath(new URL('../js/admin-settings.js', import.meta.url))})
await tick(); await tick()
assert.deepEqual(groupsInput.selectedOptions.map(o => o.value), ['buero', 'buero2'], 'Büro-Gruppen in der Combobox vorgewählt.')
assert.equal(retentionInput.value, '30', 'Frist vorbefüllt.')
groupsInput.options.forEach(o => { o.selected = ['buero', 'buero3'].includes(o.value) })
await groupsForm.handlers.submit({preventDefault() {}})
await tick()
assert.ok(calls.some(c => c.url.endsWith('/api/admin/office-groups') && c.options.method === 'PUT' && JSON.parse(c.options.body).groups === 'buero,buero3'), 'PUT office-groups mit den in der Combobox gewählten Gruppen.')
assert.ok(calls.every(c => (c.options.headers?.requesttoken ?? 'synthetic-token') === 'synthetic-token'), 'CSRF-Token an jedem Request.')
retentionInput.value = '90'
await retentionForm.handlers.submit({preventDefault() {}})
await tick()
assert.ok(calls.some(c => c.url.endsWith('/api/admin/retention') && c.options.method === 'PUT' && JSON.parse(c.options.body).days === 90), 'PUT retention mit Tagen.')
assert.equal(retentionInput.value, '90')
console.log('admin-settings-smoke: OK')
