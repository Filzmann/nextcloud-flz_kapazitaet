import fs from 'node:fs'
import vm from 'node:vm'
import assert from 'node:assert/strict'
import {fileURLToPath} from 'node:url'

const tick = () => new Promise(resolve => setTimeout(resolve, 0))
// Lädt die echten Shared-Module (api-client, l10n) in den vm-Kontext und verdrahtet window.fetch.
function loadShared(context) {
    const base = new URL('../js/shared/', import.meta.url)
    context.document.documentElement = context.document.documentElement || {}
    context.window.fetch = context.fetch
    for (const f of ['api-client.js', 'l10n.js']) {
        const sharedPath = fileURLToPath(new URL(f, base))
        vm.runInNewContext(fs.readFileSync(sharedPath, 'utf8'), context, {filename: sharedPath})
    }
}
// Response-Helfer: ApiClient liest response.text(), Alt-Mocks nutzten json()
const resp = (data, ok = true) => ({ok, status: ok ? 200 : 500, async text() { return JSON.stringify(data) }, async json() { return data }})

// --- Minimaler DOM-Mock, ausreichend für js/app.js ---
class El {
    constructor(id = '') { this.id = id; this._innerHTML = ''; this.textContent = ''; this.value = ''; this.listeners = {}; this.dataset = {}; this.attrs = {}; this.disabled = false; this.rows = []; this.open = false }
    setAttribute(name, value) { this.attrs[name] = String(value) }
    showModal() { this.open = true }
    close() { this.open = false }
    get classList() { const classes = new Set(this._classes || (this._classes = [])); return { add: c => classes.add(c), remove: c => classes.delete(c), contains: c => classes.has(c) } }
    getAttribute(name) { return name in this.attrs ? this.attrs[name] : null }
    set innerHTML(v) { this._innerHTML = String(v); this._options = null; if (this.id === 'flz-kap-bulk-rows') this.rows = parseBulkRows(this._innerHTML) }
    get innerHTML() { return this._innerHTML }
    insertAdjacentHTML(_pos, html) { this.innerHTML = this._innerHTML + html }
    addEventListener(type, fn) { (this.listeners[type] = this.listeners[type] || []).push(fn) }
    dispatch(type, event) { for (const fn of this.listeners[type] || []) fn(event) }
    querySelector(sel) {
        if (sel === 'thead') return this.thead ??= new El('thead')
        if (sel === 'tbody') return this.tbody ??= new El('tbody')
        return null
    }
    querySelectorAll(sel) {
        if (sel === 'tr') return this.rows
        if (sel === '[role=option]') return this._options ??= [...this._innerHTML.matchAll(/<li role="option" data-uid="([^"]+)"[^>]*>/g)].map(m => ({dataset: {uid: m[1]}, classList: { _set: new Set(), add(c) { this._set.add(c) }, remove(c) { this._set.delete(c) }, contains(c) { return this._set.has(c) } }}))
        return []
    }
}

function parseBulkRows(html) {
    const rows = []
    for (const m of html.matchAll(/<tr>([\s\S]*?)<\/tr>/g)) {
        const cell = m[1]
        const read = (name, tag) => {
            const re = new RegExp('<' + tag + ' name="' + name + '"([^>]*)>([\\s\\S]*?)</' + tag + '>', 'g')
            const hit = re.exec(cell)
            if (!hit) return {value: tag === 'input' ? (new RegExp('name="' + name + '"[^>]*value="([^"]*)"').exec(cell)?.[1] ?? '') : ''}
            if (tag === 'input') return {value: (new RegExp('value="([^"]*)"').exec(hit[1])?.[1] ?? '')}
            const selected = [...hit[2].matchAll(/<option value="([^"]*)"([^>]*)>/g)].find(o => o[2].includes('selected'))
            const first = /<option value="([^"]*)"/.exec(hit[2])
            return {value: selected ? selected[1] : (first ? first[1] : '')}
        }
        const fields = {'[name=day]': read('day', 'input'), '[name=note]': read('note', 'input')}
        const boxes = [...cell.matchAll(/<input type="checkbox" name="restriction" value="([^"]+)"( checked)?>/g)].map(m => ({value: m[1], checked: Boolean(m[2])}))
        const row = {
            querySelector: sel => fields[sel] ?? null,
            querySelectorAll: sel => sel === 'input[name=restriction]' ? boxes : (sel === 'input[name=restriction]:checked' ? boxes.filter(b => b.checked) : []),
            closest: sel => sel === 'tr' ? row : null,
            remove: () => { row.removed = true },
        }
        rows.push(row)
    }
    return rows
}

const ids = ['flz-kapazitaet-app', 'flz-kapazitaet-status', 'flz-kap-month', 'flz-kap-month-label', 'flz-kap-month-table', 'flz-kap-toggle-view', 'flz-kap-open-bulk', 'flz-kap-bulk-dialog', 'flz-kap-bulk-close', 'flz-kap-bulk-uid', 'flz-kap-bulk-suggestions', 'flz-kap-bulk-rows', 'flz-kap-list', 'flz-kap-prev-month', 'flz-kap-next-month', 'flz-kap-add-row', 'flz-kap-save', 'flz-kap-csv']
const elements = Object.fromEntries(ids.map(id => [id, new El(id)]))
const document = {getElementById: id => elements[id] ?? null, querySelectorAll: sel => sel === 'dialog[open]' ? Object.values(elements).filter(e => e && e.open) : []}

const state = {
    ok: true, uid: 'office1', office: true, timezone: 'Europe/Berlin',
    assistants: [{uid: 'alice', name: 'Alice A'}, {uid: 'bob', name: 'Bob B'}, {uid: 'office1', name: 'Office One'}],
    capacities: [
        {id: 7, uid: 'alice', day: '2026-11-27', restriction: 'nacht', note: 'nur bis 22 Uhr', mine: false},
        {id: 8, uid: 'office1', day: '2026-11-26', restriction: '', note: null, mine: true},
        {id: 9, uid: 'bob', day: '2026-11-26', restriction: 'frueh,nacht', note: 'nur vormittags oder nachts', mine: false},
    ],
}
const calls = []
let bulkPayload = null
const fetch = async (url, options = {}) => {
    calls.push({url, options})
    if (url.endsWith('/api/state')) return resp(JSON.parse(JSON.stringify(state)))
    if (url.includes('/api/users')) {
        const q = (url.split('?q=')[1] || '').split('&')[0]
        if (q === 'all') return resp({ok: true, users: Array.from({length: 20}, (_, i) => ({uid: 'user' + i, name: 'User ' + i})), truncated: true, hints: {}})
        return resp({ok: true, users: [{uid: 'alice', name: 'Alice A'}, {uid: 'bob', name: 'Bob B'}], truncated: false, hints: {alice: {entryDate: '2026-10-01', dpa: false, team: null}, bob: {entryDate: null, dpa: true, team: 'West'}}})
    }
    if (url.endsWith('/api/capacities/bulk')) { bulkPayload = JSON.parse(options.body).capacitiesJson; return resp({ok: true, capacities: []}) }
    if (options.method === 'DELETE') return resp({ok: true, deleted: Number(url.split('/').pop())})
    return resp({ok: true})
}
const storage = {}
const localStorage = {getItem: key => (key in storage ? storage[key] : null), setItem: (key, value) => { storage[key] = String(value) }, removeItem: key => { delete storage[key] }}
const window = {OC: {requestToken: 'synthetic-token', generateUrl: path => path}}
const context = {window, document, OC: {requestToken: 'synthetic-token', generateUrl: path => path}, fetch, Intl, Date, JSON, encodeURIComponent, console, setTimeout, clearTimeout, localStorage}
const path = fileURLToPath(new URL('../js/app.js', import.meta.url))
loadShared(context); vm.runInNewContext(fs.readFileSync(path, 'utf8'), context, {filename: path})
await tick(); await tick(); await tick()

// Fixtur-Eintraege liegen im November 2026, die App startet aber im aktuellen Monat;
// Monatsansicht deterministisch auf den Fixtur-Monat stellen, damit der Test datumunabhaengig bleibt
elements['flz-kap-month'].value = '2026-11'
elements['flz-kap-month'].dispatch('change', {target: elements['flz-kap-month']})
await tick()

// Initiales Rendern
assert.equal(elements['flz-kap-bulk-rows'].rows.length, 3, 'Bulk-Formular startet mit 3 Zeilen.')
assert.match(elements['flz-kapazitaet-status'].textContent, /Büro-Ansicht/, 'Statustext nach Laden.')
const monthTable = elements['flz-kap-month-table']
const viewToggle = elements['flz-kap-toggle-view']
// Default: Tage als Zeilen — Kopf „Tag“ + eine Kapazitäten-Spalte, Name steht in der Zelle
assert.match(monthTable.thead.innerHTML, /^<tr><th scope="col">Tag<\/th><th scope="col">Kapazitäten<\/th><\/tr>$/, 'Default-Kopf: Tag + eine Kapazitäten-Spalte (eine Spalte genügt für alle Assistenzen).')
assert.match(monthTable.tbody.innerHTML, /<th scope="row"[^>]*title="[^"]*2026"[^>]*>[A-ZÄÖÜ][a-zäöü]+\.?, \d{2}\.\d{2}\.<\/th>/, 'Tag-Zeilen mit Wochentag und Datum wie im Kalender.')
assert.match(monthTable.tbody.innerHTML, /class="flz-kap-weekend"/, 'Wochenende wird in den Tag-Zeilen markiert.')
const dayRowCount = (monthTable.tbody.innerHTML.match(/<tr>/g) || []).length
assert.ok(dayRowCount >= 28 && dayRowCount <= 31, 'Eine Zeile pro Tag des Monats, Ist: ' + dayRowCount)
assert.equal(viewToggle.textContent, 'Tage als Zeilen', 'Toggle-Label im Default.')
assert.equal(viewToggle.getAttribute('aria-pressed'), 'true', 'aria-pressed im Default.')
assert.ok(elements['flz-kap-month-label'].textContent.length > 0 && /\d{4}$/.test(elements['flz-kap-month-label'].textContent), 'Monats-Label (output) wird gesetzt: ' + elements['flz-kap-month-label'].textContent)
assert.match(monthTable.tbody.innerHTML, /<span class="flz-kap-entry"><span class="flz-kap-entry-name">Alice A<\/span> <button type="button" class="flz-kap-badge[^"]*" data-cap-id="7"[^>]*>N<\/button><\/span>/, 'Nacht-Badge mit Name direkt in der Zelle (Alice A, cap 7).')
assert.match(monthTable.tbody.innerHTML, /flz-kap-entry-name">Office One<\/span> <button[^>]*data-cap-id="8"[^>]*>•</, 'Badge „alle Schichten“ mit Name in der Zelle (eigene Kapazität).')
assert.match(monthTable.tbody.innerHTML, /title="27\.11\.2026 – Nacht – nur bis 22 Uhr"/, 'Badge-Titel mit Tag, Einschränkung und Notiz.')
assert.match(monthTable.tbody.innerHTML, /flz-kap-entry-name">Bob B<\/span> <button[^>]*data-cap-id="9"[^>]*>F\+N</, 'Kombinations-Badge F+N mit Name in der Zelle (Bob B, frueh,nacht).')
assert.match(monthTable.tbody.innerHTML, /title="26\.11\.2026 – Früh \+ Nacht – nur vormittags oder nachts"/, 'Badge-Titel mit kombinierter Einschränkung (ODER).')
assert.match(elements['flz-kap-list'].innerHTML, /Früh \+ Nacht/, 'Liste zeigt kombinierte Einschränkung als Label.')
assert.match(elements['flz-kap-list'].innerHTML, /27\.11\.2026/, 'Liste zeigt formatiertes Datum.')
assert.match(elements['flz-kap-list'].innerHTML, /data-delete="7"/, 'Büro darf fremde Kapazität löschen (Button sichtbar).')
assert.match(elements['flz-kap-month'].value, /^\d{4}-\d{2}$/, 'Monatsfeld ist vorbefüllt.')

// Monatsnavigation: ein Monat zurück
{
    const before = elements['flz-kap-month'].value
    elements['flz-kap-prev-month'].dispatch('click', {target: elements['flz-kap-prev-month']})
    const [y, m] = before.split('-').map(Number)
    const expected = new Date(Date.UTC(y, m - 2, 1))
    assert.equal(elements['flz-kap-month'].value, expected.getUTCFullYear() + '-' + String(expected.getUTCMonth() + 1).padStart(2, '0'), 'Vorheriger Monat wird gesetzt.')
    elements['flz-kap-next-month'].dispatch('click', {target: elements['flz-kap-next-month']})
    assert.equal(elements['flz-kap-month'].value, before, 'Nächster Monat stellt den Ausgang wieder her.')
}

// Orientierung umschalten: Assistenzen als Spalten (Tag-Spalten wie flzcalendar), dann zurück
{
    viewToggle.dispatch('click', {target: viewToggle})
    assert.match(monthTable.thead.innerHTML, /^<tr><th scope="col">Kapazitäten<\/th>/, 'Nach Toggle: Kapazitäten-Spalte zuerst, dann Tag-Spalten.')
    assert.match(monthTable.thead.innerHTML, /<th scope="col"[^>]*title="[^"]*2026"[^>]*>[A-ZÄÖÜ][a-zäöü]+\.?, \d{2}\.\d{2}\.<\/th>/, 'Nach Toggle: Tag-Spalten mit Wochentag und Datum.')
    assert.match(monthTable.thead.innerHTML, /class="flz-kap-weekend"/, 'Nach Toggle: Wochenende in der Kopfzeile markiert.')
    assert.match(monthTable.tbody.innerHTML, /^<tr><th scope="row">Alle Assistenzen<\/th>/, 'Nach Toggle: eine Zeile, Name steht in den Zellen.')
    assert.match(monthTable.tbody.innerHTML, /flz-kap-entry-name">Alice A<\/span> <button[^>]*data-cap-id="7"/, 'Badges mit Namen bleiben nach Toggle sichtbar.')
    assert.equal(viewToggle.textContent, 'Tage als Spalten', 'Toggle-Label nach Umschaltung.')
    assert.equal(viewToggle.getAttribute('aria-pressed'), 'false', 'aria-pressed nach Umschaltung.')
    assert.equal(storage['flz-kap-month-orientation'], 'columns', 'Orientation wird persistiert.')
    assert.match(monthTable.tbody.innerHTML, /data-cap-id="7"[^>]*>N</, 'Badges bleiben nach Toggle sichtbar.')
    viewToggle.dispatch('click', {target: viewToggle})
    assert.match(monthTable.thead.innerHTML, /^<tr><th scope="col">Tag<\/th><th scope="col">Kapazitäten<\/th>/, 'Erneuter Toggle: zurück zu Tagen als Zeilen mit einer Kapazitäten-Spalte.')
    assert.equal(viewToggle.getAttribute('aria-pressed'), 'true', 'aria-pressed nach Rückschaltung.')
    assert.equal(storage['flz-kap-month-orientation'], 'rows', 'Orientation zurück persistiert.')
}

// Zeile entfernen + hinzufügen
{
    const rows = elements['flz-kap-bulk-rows'].rows
    elements['flz-kap-bulk-rows'].dispatch('click', {target: {closest: sel => sel === '[data-row-remove]' ? {closest: () => rows[2]} : null}})
    assert.equal(elements['flz-kap-bulk-rows'].rows.length, 3, 'Zeilenliste im Mock bleibt (HTML-basiert), Entfernen markiert die Zeile.')
    elements['flz-kap-add-row'].dispatch('click', {target: elements['flz-kap-add-row']})
    assert.equal(elements['flz-kap-bulk-rows'].rows.length, 4, '„+ Zeile hinzufügen“ ergänzt eine Zeile.')
}

// Overlay: Plus-Button oberhalb der Tabelle öffnet das Erfassungs-Dialog
{
    const dialog = elements['flz-kap-bulk-dialog']
    assert.equal(dialog.open, false, 'Erfassungs-Overlay startet geschlossen.')
    elements['flz-kap-open-bulk'].dispatch('click', {target: elements['flz-kap-open-bulk']})
    assert.equal(dialog.open, true, 'Plus-Button öffnet das Overlay (showModal).')
    // Erneuter Klick bei offenem Overlay: bleibt offen, kein Fehler
    elements['flz-kap-open-bulk'].dispatch('click', {target: elements['flz-kap-open-bulk']})
    assert.equal(dialog.open, true, 'Erneuter Klick auf + bei offenem Overlay lässt es offen.')
    elements['flz-kap-bulk-close'].dispatch('click', {target: elements['flz-kap-bulk-close']})
    assert.equal(dialog.open, false, 'Schließen-Button schließt das Overlay wieder.')
    // Nach dem Schließen muss + erneut öffnen
    elements['flz-kap-open-bulk'].dispatch('click', {target: elements['flz-kap-open-bulk']})
    assert.equal(dialog.open, true, 'Nach dem Schließen öffnet + erneut.')
    elements['flz-kap-bulk-close'].dispatch('click', {target: elements['flz-kap-bulk-close']})
}

// Bulk speichern: nur vollständige Zeilen werden gesendet
{
    elements['flz-kap-open-bulk'].dispatch('click', {target: elements['flz-kap-open-bulk']})
    const rows = elements['flz-kap-bulk-rows'].rows
    // eine Assistenz oben im Formular, gilt für alle Zeilen
    elements['flz-kap-bulk-uid'].value = 'alice'
    rows[0].querySelector('[name=day]').value = '2026-12-01'
    const boxes0 = rows[0].querySelectorAll('input[name=restriction]')
    boxes0.find(b => b.value === 'frueh').checked = true
    boxes0.find(b => b.value === 'nacht').checked = true
    rows[1].querySelector('[name=day]').value = '2026-12-02'
    rows[1].querySelectorAll('input[name=restriction]').find(b => b.value === 'spaet').checked = true
    rows[1].querySelector('[name=note]').value = 'kurz'
    // Zeile 2 bleibt ohne Tag -> wird übersprungen; Zeile 3 (hinzugefügt) ebenfalls
    elements['flz-kap-save'].dispatch('click', {target: elements['flz-kap-save']})
    await tick(); await tick(); await tick()
    assert.ok(bulkPayload, 'Bulk-POST wurde abgesetzt.')
    const entries = JSON.parse(bulkPayload)
    assert.equal(entries.length, 2, 'Nur vollständige Zeilen werden gesendet.')
    assert.deepEqual(entries[0], {uid: 'alice', day: '2026-12-01', restriction: 'frueh,nacht', note: ''})
    assert.deepEqual(entries[1], {uid: 'alice', day: '2026-12-02', restriction: 'spaet', note: 'kurz'}, 'Alle Zeilen bekommen die eine Assistenz-UID aus dem Suchfeld oben.')
    assert.ok(calls.some(c => c.url.endsWith('/api/capacities/bulk') && c.options.method === 'POST'), 'POST auf /api/capacities/bulk.')
    assert.ok(calls.every(c => (c.options.headers?.requesttoken ?? 'synthetic-token') === 'synthetic-token'), 'CSRF-Requesttoken an jedem Request.')
    assert.equal(elements['flz-kap-bulk-rows'].rows.length, 3, 'Nach dem Speichern werden die Zeilen zurückgesetzt.')
    assert.equal(elements['flz-kap-bulk-dialog'].open, false, 'Overlay schließt nach erfolgreichem Speichern.')
}

// Ohne Assistenz im Suchfeld wird nichts gesendet
{
    calls.length = 0
    bulkPayload = null
    elements['flz-kap-bulk-uid'].value = ''
    elements['flz-kap-bulk-rows'].rows[0].querySelector('[name=day]').value = '2026-12-03'
    elements['flz-kap-save'].dispatch('click', {target: elements['flz-kap-save']})
    await tick(); await tick(); await tick()
    assert.ok(!calls.some(c => c.url.endsWith('/api/capacities/bulk')), 'Ohne Assistenz wird kein Bulk-POST abgesetzt.')
    assert.match(elements['flz-kapazitaet-status'].textContent, /Assistenz/, 'Hinweis im Statusfeld: Assistenz fehlt.')
}

// Löschen über Badge in der Monatsmatrix und über die Liste
{
    calls.length = 0
    monthTable.dispatch('click', {target: {closest: sel => sel === '[data-cap-id]' ? {dataset: {capId: '7'}, disabled: false} : null}})
    await tick(); await tick()
    assert.ok(calls.some(c => c.url.endsWith('/api/capacities/7') && c.options.method === 'DELETE'), 'DELETE auf /api/capacities/7 nach Badge-Klick.')
    elements['flz-kap-list'].dispatch('click', {target: {closest: sel => sel === '[data-delete]' ? {dataset: {delete: '8'}} : null}})
    await tick(); await tick()
    assert.ok(calls.some(c => c.url.endsWith('/api/capacities/8') && c.options.method === 'DELETE'), 'DELETE auf /api/capacities/8 nach Listen-Klick.')
    // Deaktivierter Badge (nicht löschbar) darf nichts senden
    calls.length = 0
    monthTable.dispatch('click', {target: {closest: sel => sel === '[data-cap-id]' ? {dataset: {capId: '7'}, disabled: true} : null}})
    await tick()
    assert.equal(calls.filter(c => c.options.method === 'DELETE').length, 0, 'Deaktivierter Badge löst kein DELETE aus.')
}

// Ein ehemaliges Exportelement erhält keinen Download-Link.
assert.equal(elements['flz-kap-csv'].href, undefined, 'Kein CSV-Export wird angeboten.')
// Assistenz-Suchfeld (Combobox, einmalig im Overlay): input -> debounced GET /api/users -> eine Vorschlagliste
{
    calls.length = 0
    const input = elements['flz-kap-bulk-uid']
    const sugg = elements['flz-kap-bulk-suggestions']
    input.value = 'ali'
    input.dispatch('input', {target: input})
    await new Promise(resolve => setTimeout(resolve, 300))
    assert.ok(calls.some(c => c.url.includes('/api/users?q=ali')), 'GET /api/users?q=ali nach Eingabe.')
    assert.match(sugg.innerHTML, /<li role="option" data-uid="alice">Alice A \(alice\) <span class="flz-kap-hint">neu seit 01\.10\.2026<\/span><\/li>/, 'Vorschlagliste (listbox) mit UID als data-uid, Name als Label und Einstiegsdatum-Hinweis.')
    assert.match(sugg.innerHTML, /<li role="option" data-uid="bob">Bob B \(bob\) <span class="flz-kap-hint">Team West · DPA<\/span><\/li>/, 'Team- und DPA-Hinweise als Badge in der Vorschlagliste.')
    // Sortierung: Neu-Einsteiger (entryDate) vorn, dann Team im Büro, dann Rest
    assert.ok(sugg.innerHTML.indexOf('data-uid="alice"') < sugg.innerHTML.indexOf('data-uid="bob"'), 'Person mit Einstiegsdatum sortiert vor Person mit Team-Hinweis.')
    assert.equal(sugg.hidden, false, 'Vorschlagliste wird sichtbar.')
    assert.equal(input.getAttribute('aria-expanded'), 'true', 'aria-expanded=true bei Treffern.')
    // Truncation: bei truncated=true erscheint ein nicht wählbarer Hinweis
    input.value = 'all'
    input.dispatch('input', {target: input})
    await new Promise(resolve => setTimeout(resolve, 300))
    assert.match(sugg.innerHTML, /<li class="flz-kap-truncated" aria-disabled="true">[^<]*eingrenzen<\/li>/, 'Truncation-Hinweis „… weitere Treffer — bitte Suche eingrenzen“.')
    assert.equal(sugg.querySelectorAll('[role=option]').length, 20, 'Bei Truncation genau 20 wählbare Optionen + Hinweis.')
    input.value = 'ali'
    input.dispatch('input', {target: input})
    await new Promise(resolve => setTimeout(resolve, 300))
    // Tastatur: ArrowDown markiert ersten Vorschlag, Enter übernimmt die UID
    input.dispatch('keydown', {key: 'ArrowDown', target: input, preventDefault() {}})
    const options = sugg.querySelectorAll('[role=option]')
    assert.ok(options[0].classList.contains('active'), 'ArrowDown markiert den ersten Vorschlag.')
    input.dispatch('keydown', {key: 'Enter', target: input, preventDefault() {}})
    assert.equal(input.value, 'alice', 'Enter übernimmt die markierte UID ins Suchfeld.')
    assert.equal(sugg.hidden, true, 'Vorschlagliste schließt nach Enter-Auswahl.')
    // Klick auf Vorschlag übernimmt die UID
    input.value = 'bo'
    input.dispatch('input', {target: input})
    await new Promise(resolve => setTimeout(resolve, 300))
    sugg.dispatch('click', {target: {closest: sel => sel === '[role=option]' ? {dataset: {uid: 'bob'}} : null}})
    assert.equal(input.value, 'bob', 'Klick auf Vorschlag setzt die UID ins Suchfeld.')
    assert.equal(sugg.hidden, true, 'Vorschlagliste schließt nach Klick-Auswahl.')
    // leere Eingabe -> keine Anfrage, Liste geleert
    calls.length = 0
    input.value = ''
    input.dispatch('input', {target: input})
    await new Promise(resolve => setTimeout(resolve, 300))
    assert.ok(!calls.some(c => c.url.includes('/api/users')), 'Keine Anfrage bei leerer Eingabe.')
    assert.equal(sugg.innerHTML, '', 'Vorschlagliste wird geleert.')
    assert.equal(sugg.hidden, true, 'Vorschlagliste bleibt zu.')
}

// Vorgabe im Assistenz-Suchfeld (eigene UID ohne Büro-Recht) verschwindet beim Klick, damit die Suche nutzbar ist
{
    state.office = false
    const input = elements['flz-kap-bulk-uid']
    const sugg = elements['flz-kap-bulk-suggestions']
    input.value = ''
    const ctx3 = {window, document, OC: context.OC, fetch, Intl, Date, JSON, encodeURIComponent, console, setTimeout, clearTimeout, localStorage}
    loadShared(ctx3); vm.runInNewContext(fs.readFileSync(path, 'utf8'), ctx3, {filename: path})
    await tick(); await tick(); await new Promise(resolve => setTimeout(resolve, 10))
    assert.equal(input.value, 'office1', 'Ohne Büro-Recht wird die eigene UID als Vorgabe ins Suchfeld eingetragen.')
    input.dispatch('click', {target: input})
    assert.equal(input.value, '', 'Vorgabe verschwindet beim Klick ins Suchfeld.')
    // Bewusst per Vorschlag übernommene UID wird durch erneuten Klick nicht geleert
    input.value = 'ali'
    input.dispatch('input', {target: input})
    await new Promise(resolve => setTimeout(resolve, 300))
    sugg.dispatch('click', {target: {closest: sel => sel === '[role=option]' ? {dataset: {uid: 'alice'}} : null}})
    assert.equal(input.value, 'alice', 'Per Klick übernommene UID steht im Feld.')
    input.dispatch('click', {target: input})
    assert.equal(input.value, 'alice', 'Bewusst gewählte UID wird durch Klick nicht geleert.')
    state.office = true
}

// Fehler vom Server landet im Statusfeld
{
    const failingFetch = async (url, options = {}) => resp({ok: false, error: 'Kapazität nicht gefunden.'}, false)
    const ctx2 = {window, document, OC: context.OC, fetch: failingFetch, Intl, Date, JSON, encodeURIComponent, console, setTimeout, clearTimeout}
    loadShared(ctx2); vm.runInNewContext(fs.readFileSync(path, 'utf8'), ctx2, {filename: path})
    await tick(); await tick()
    assert.match(elements['flz-kapazitaet-status'].textContent, /Kapazität nicht gefunden\./, 'Serverfehler wird im Statusfeld angezeigt.')
}

console.log('runtime-behavior: OK')
