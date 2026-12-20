import fs from 'node:fs'
import vm from 'node:vm'
import assert from 'node:assert/strict'
import {fileURLToPath} from 'node:url'

const tick = () => new Promise(resolve => setTimeout(resolve, 0))

// Statische Vertragsprüfung: Admin-Demo-JS, Template-Partial und Routen greifen zusammen
const jsPath = fileURLToPath(new URL('../js/admin-demo.js', import.meta.url))
const js = fs.readFileSync(jsPath, 'utf8')
const partial = fs.readFileSync(new URL('../templates/partials/backend/panel-demo.php', import.meta.url), 'utf8')
const template = fs.readFileSync(new URL('../templates/admin.php', import.meta.url), 'utf8')
const routes = fs.readFileSync(new URL('../appinfo/routes.php', import.meta.url), 'utf8')
for (const contract of ['/api/admin/demo-pack/install', '/api/admin/demo-pack/cleanup', '{"confirmed":true}', 'requesttoken', 'flz-kap-demo-install', 'flz-kap-demo-cleanup', 'flz-kap-demo-confirm', 'flz-kap-demo-cleanup-confirm', 'flz-kap-demo-status', 'flz-kap-demo-notice']) if (!js.includes(contract)) throw new Error(`Admin-Demo-JS-Vertrag fehlt: ${contract}`)
for (const route of ['/api/admin/demo-pack/install', '/api/admin/demo-pack/cleanup']) if (!routes.includes(route)) throw new Error(`Demo-Route fehlt: ${route}`)
for (const contract of ['flz-kap-demo-status', 'flz-kap-demo-install', 'flz-kap-demo-cleanup', 'flz-kap-demo-confirm', 'flz-kap-demo-cleanup-confirm', 'aria-live="polite"', 'type="checkbox"', 'disabled']) if (!partial.includes(contract)) throw new Error(`Demo-Partial-Vertrag fehlt: ${contract}`)
if (!template.includes("script('flz_kapazitaet', 'admin-demo')")) throw new Error('admin.php registriert admin-demo.js nicht.')
if (!template.includes('partials/backend/panel-demo.php')) throw new Error('admin.php bindet das Demo-Partial nicht ein.')
if (js.includes('prompt(') || js.includes('alert(') || /\bconfirm\s*\(/.test(js)) throw new Error('Browser-Prompts sind nicht erlaubt.')

// Laufzeit: Buttons erst nach ausdruecklicher Bestaetigung aktiv, Requests mit CSRF-Token und confirmed:true
function node(extra = {}) { return {innerHTML: '', textContent: '', checked: false, disabled: false, hidden: true, handlers: {}, addEventListener(type, fn) { this.handlers[type] = fn }, ...extra} }
const confirmBox = node(), installBtn = node({disabled: true}), cleanupConfirm = node(), cleanupBtn = node({disabled: true}), notice = node(), status = node()
const nodes = {
    'flz-kap-demo-confirm': confirmBox,
    'flz-kap-demo-install': installBtn,
    'flz-kap-demo-cleanup-confirm': cleanupConfirm,
    'flz-kap-demo-cleanup': cleanupBtn,
    'flz-kap-demo-notice': notice,
    'flz-kap-demo-status': status,
}
const calls = []
const resp = (data, ok = true, statusCode = ok ? 200 : 403) => ({ok, status: statusCode, async text() { return JSON.stringify(data) }, async json() { return data }})
const fetch = async (url, options = {}) => {
    calls.push({url, options})
    if (url.endsWith('/api/admin/demo-pack/install')) return resp({result: {created: 3, capacities: [11, 12, 13], accounts: {createdUsers: 1}}})
    if (url.endsWith('/api/admin/demo-pack/cleanup')) return resp({result: {deletedCapacities: 3, deletedUsers: 1}})
    return resp({error: 'unbekannt'}, false, 404)
}
const window = {OC: {requestToken: 'synthetic-token', generateUrl: path => '/apps/flz_kapazitaet' + path}, OCA: {FlzKapazitaet: {Shared: {l10n: {t: text => text}}}}}
const context = {window, document: {addEventListener(type, fn) { if (type === 'DOMContentLoaded') fn() }, getElementById: id => nodes[id] ?? null}, OC: window.OC, fetch, console, JSON, t: (_app, text) => text}
vm.runInNewContext(js, context, {filename: jsPath})
await tick(); await tick(); await tick()

// Ohne Bestaetigung bleiben die Buttons deaktiviert; Klick ohne Checkbox tut nichts
installBtn.handlers.click()
await tick(); await tick(); await tick()
assert.equal(calls.length, 0, 'Ohne bestätigte Checkbox darf kein Request auslöserlich sein.')

// Checkbox bestätigt -> Button aktiv; Klick sendet confirmed:true mit requesttoken
confirmBox.checked = true
confirmBox.handlers.change()
assert.equal(installBtn.disabled, false, 'Nach Bestätigung muss der Install-Button aktiv sein.')
await installBtn.handlers.click()
await tick(); await tick(); await tick()
const installCall = calls.find(c => c.url.endsWith('/api/admin/demo-pack/install'))
assert.ok(installCall, 'Install-Request fehlt.')
assert.equal(installCall.options.method, 'POST')
assert.equal(JSON.parse(installCall.options.body).confirmed, true, 'Request muss confirmed:true senden.')
assert.equal(installCall.options.headers.requesttoken, 'synthetic-token', 'CSRF-Token fehlt am Request.')
assert.equal(confirmBox.checked, false, 'Checkbox wird nach erfolgreichem Request zurückgesetzt.')
assert.match(notice.textContent, /3/, 'Erfolgsmeldung muss die Anzahl der Demo-Kapazitäten nennen.')
assert.match(status.textContent, /aktiv/, 'Statusanzeige muss nach Install "aktiv" melden.')

// Cleanup analog
cleanupConfirm.checked = true
cleanupConfirm.handlers.change()
assert.equal(cleanupBtn.disabled, false)
await cleanupBtn.handlers.click()
await tick(); await tick(); await tick()
const cleanupCall = calls.find(c => c.url.endsWith('/api/admin/demo-pack/cleanup'))
assert.ok(cleanupCall, 'Cleanup-Request fehlt.')
assert.equal(JSON.parse(cleanupCall.options.body).confirmed, true)
assert.match(notice.textContent, /3/, 'Cleanup-Meldung muss die Anzahl entfernter Kapazitäten nennen.')
assert.match(status.textContent, /nicht aktiv/, 'Statusanzeige muss nach Cleanup "nicht aktiv" melden.')

// Fehlerpfad: HTTP-Fehler landet als generische Meldung in der Notice, ohne technische Details
const failingFetch = async () => resp({error: 'Keine Berechtigung.'}, false, 403)
context.fetch = failingFetch
confirmBox.checked = true
confirmBox.handlers.change()
await installBtn.handlers.click()
await tick(); await tick(); await tick()
assert.match(notice.textContent, /Keine Berechtigung/, 'Fehlermeldung des Servers muss angezeigt werden.')
console.log('admin-demo-smoke: OK')
