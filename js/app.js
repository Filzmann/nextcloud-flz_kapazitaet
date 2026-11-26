(function () {
    'use strict'
    const root = document.getElementById('flz-kapazitaet-app')
    if (!root) return
    const status = document.getElementById('flz-kapazitaet-status')
    const monthInput = document.getElementById('flz-kap-month')
    const monthLabel = document.getElementById('flz-kap-month-label')
    const monthTable = document.getElementById('flz-kap-month-table')
    const viewToggle = document.getElementById('flz-kap-toggle-view')
    const bulkRows = document.getElementById('flz-kap-bulk-rows')
    const listBody = document.getElementById('flz-kap-list')

    const esc = value => String(value ?? '').replace(/[&<>"']/g, character => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot', "'": '&#039;'}[character]))
    const url = path => OC.generateUrl('/apps/flz_kapazitaet' + path)
    const pad = n => String(n).padStart(2, '0')
    const tz = () => String(state.timezone || 'UTC')
    const tzParts = date => { const p = {}; for (const part of new Intl.DateTimeFormat('en-US', {timeZone: tz(), hourCycle: 'h23', year: 'numeric', month: '2-digit', day: '2-digit'}).formatToParts(date)) p[part.type] = part.value; return {year: Number(p.year), month: Number(p.month), day: Number(p.day)} }
    const todayMonth = () => { const p = tzParts(new Date()); return p.year + '-' + pad(p.month) }
    const monthDays = ym => { const [y, m] = ym.split('-').map(Number); const last = new Date(Date.UTC(y, m, 0)).getUTCDate(); const days = []; for (let d = 1; d <= last; d++) days.push(y + '-' + pad(m) + '-' + pad(d)); return days }
    const shiftMonth = (ym, delta) => { const [y, m] = ym.split('-').map(Number); const d = new Date(Date.UTC(y, m - 1 + delta, 1)); return d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1) }
    const RESTRICTIONS = [['', 'alle Schichten'], ['frueh', 'Früh'], ['spaet', 'Spät'], ['tag', 'Tag'], ['nacht', 'Nacht']]
    // Einschränkung ist eine Komma-Liste (ODER): '' = alle Schichten, sonst z. B. 'frueh,nacht'
    const restrictionLabel = r => r === '' ? 'alle Schichten' : String(r).split(',').map(p => (RESTRICTIONS.find(item => item[0] === p) || ['', p])[1]).join(' + ')
    const badgeLabel = r => r === '' ? '•' : String(r).split(',').map(p => ({frueh: 'F', spaet: 'S', tag: 'T', nacht: 'N'})[p] || p).join('+')
    const assistantName = uid => (state.assistants.find(a => a.uid === uid) || {}).name || uid
    const fmtDay = iso => { const [y, m, d] = iso.split('-'); return d + '.' + m + '.' + y }
    const dayDate = iso => { const [y, m, d] = iso.split('-').map(Number); return new Date(Date.UTC(y, m - 1, d)) }
    const isWeekend = iso => { const dow = dayDate(iso).getUTCDay(); return dow === 0 || dow === 6 }
    const fmtDayHeader = iso => new Intl.DateTimeFormat('de-DE', {timeZone: tz(), weekday: 'short', day: '2-digit', month: '2-digit'}).format(dayDate(iso))
    const fmtDayTitle = iso => new Intl.DateTimeFormat('de-DE', {timeZone: tz(), weekday: 'long', day: '2-digit', month: 'long', year: 'numeric'}).format(dayDate(iso))
    const monthTitle = ym => { const [y, m] = ym.split('-').map(Number); return new Intl.DateTimeFormat('de-DE', {timeZone: tz(), month: 'long', year: 'numeric'}).format(new Date(Date.UTC(y, m - 1, 1))) }
    const canDelete = cap => state.office || cap.mine

    let state = {uid: null, office: false, timezone: 'UTC', assistants: [], capacities: []}
    let bulkInitialized = false
    // Default wie flzcalendar-Grunddarstellung: Tage als Zeilen (eine Zeile pro Tag, Spalten = Assistenzen)
    const store = typeof localStorage !== 'undefined' ? localStorage : null
    let daysAsRows = !store || store.getItem('flz-kap-month-orientation') !== 'columns'

    async function api(path, options = {}) {
        const response = await fetch(url(path), {credentials: 'same-origin', headers: {'Content-Type': 'application/json', requesttoken: OC.requestToken}, ...options})
        const data = await response.json()
        if (!response.ok || !data.ok) throw new Error(data.error || 'Fehler bei der Anfrage.')
        return data
    }

    async function reload() {
        status.textContent = 'Daten werden geladen …'
        state = await api('/api/state')
        if (!state.assistants.some(a => a.uid === state.uid)) state.assistants.unshift({uid: state.uid, name: assistantName(state.uid) + ' (ich)'})
        state.assistants.sort((a, b) => a.name.localeCompare(b.name, 'de'))
        if (!monthInput.value) monthInput.value = todayMonth()
        if (!bulkInitialized) { bulkInitialized = true; renderBulkRows(3) }
        renderMonth()
        renderList()
        status.textContent = state.office ? 'Büro-Ansicht: alle Kapazitäten sichtbar.' : 'Nur eigene Kapazitäten sichtbar.'
    }

    function dayBadges(uid, day, byUidDay) {
        const caps = byUidDay[uid + '|' + day] || []
        return caps.map(c => '<button type="button" class="flz-kap-badge' + (c.restriction === 'nacht' ? ' flz-kap-badge-n' : '') + '" data-cap-id="' + c.id + '" title="' + esc(fmtDay(day) + ' – ' + restrictionLabel(c.restriction) + (c.note ? ' – ' + c.note : '')) + '"' + (canDelete(c) ? '' : ' disabled') + '>' + esc(badgeLabel(c.restriction)) + '</button>').join('')
    }

    function renderMonth() {
        const ym = monthInput.value
        const days = monthDays(ym)
        const byUidDay = {}
        for (const cap of state.capacities) { (byUidDay[cap.uid + '|' + cap.day] = byUidDay[cap.uid + '|' + cap.day] || []).push(cap) }
        if (monthLabel) monthLabel.textContent = monthTitle(ym)
        if (viewToggle) {
            viewToggle.textContent = daysAsRows ? 'Tage als Zeilen' : 'Assistenzen als Spalten'
            viewToggle.setAttribute('aria-pressed', daysAsRows ? 'true' : 'false')
        }
        if (daysAsRows) renderMonthRows(days, byUidDay)
        else renderMonthColumns(days, byUidDay)
    }

    // Default: eine Zeile pro Tag, eine Spalte pro Assistenz
    function renderMonthRows(days, byUidDay) {
        monthTable.querySelector('thead').innerHTML = '<tr><th scope="col">Tag</th>' + state.assistants.map(a => '<th scope="col">' + esc(a.name) + '</th>').join('') + '</tr>'
        monthTable.querySelector('tbody').innerHTML = days.map(d => '<tr><th scope="row"' + (isWeekend(d) ? ' class="flz-kap-weekend"' : '') + ' title="' + esc(fmtDayTitle(d)) + '">' + esc(fmtDayHeader(d)) + '</th>'
            + state.assistants.map(a => '<td class="flz-kap-day' + (isWeekend(d) ? ' flz-kap-weekend' : '') + '">' + dayBadges(a.uid, d, byUidDay) + '</td>').join('')
            + '</tr>').join('')
    }

    // Umschaltbar: eine Zeile pro Assistenz, eine Spalte pro Tag (Darstellung wie flzcalendar)
    function renderMonthColumns(days, byUidDay) {
        monthTable.querySelector('thead').innerHTML = '<tr><th scope="col">Assistenz</th>' + days.map(d => '<th scope="col"' + (isWeekend(d) ? ' class="flz-kap-weekend"' : '') + ' title="' + esc(fmtDayTitle(d)) + '">' + esc(fmtDayHeader(d)) + '</th>').join('') + '</tr>'
        monthTable.querySelector('tbody').innerHTML = state.assistants.map(a => '<tr><th scope="row">' + esc(a.name) + '</th>'
            + days.map(d => '<td class="flz-kap-day' + (isWeekend(d) ? ' flz-kap-weekend' : '') + '">' + dayBadges(a.uid, d, byUidDay) + '</td>').join('')
            + '</tr>').join('')
    }

    function bulkRowHtml(index) {
        // Einschränkung als Checkboxen: keine Auswahl = alle Schichten des Tages; Mehrfachauswahl (z. B. Nacht + Früh) wird als Komma-Liste gesendet
        const restrictionBoxes = RESTRICTIONS.slice(1).map(r => '<label class="flz-kap-restrict"><input type="checkbox" name="restriction" value="' + r[0] + '"> ' + esc(r[1]) + '</label>').join('')
        // Komfortsuche: Freitext-Suche nach UID/Anzeigename, Datalist wird serverseitig befüllt (/api/users, nur Büro sieht fremde Nutzer)
        const uidValue = state.office ? '' : esc(state.uid)
        return '<tr><td><input name="uid" type="search" list="flz-kap-users" autocomplete="off" required value="' + uidValue + '" placeholder="UID oder Name suchen" aria-label="Assistenz Zeile ' + (index + 1) + '"></td>'
            + '<td><input name="day" type="date" required aria-label="Tag Zeile ' + (index + 1) + '"></td>'
            + '<td class="flz-kap-restriction-cell"><fieldset class="flz-kap-restriction-boxes"><legend class="hidden-visually">Einschränkung Zeile ' + (index + 1) + ' (keine Auswahl = alle Schichten)</legend>' + restrictionBoxes + '</fieldset></td>'
            + '<td><input name="note" maxlength="500" aria-label="Notiz Zeile ' + (index + 1) + '"></td>'
            + '<td><button type="button" data-row-remove aria-label="Zeile ' + (index + 1) + ' entfernen">Entfernen</button></td></tr>'
    }

    function renderBulkRows(count) {
        const start = bulkRows.querySelectorAll('tr').length
        for (let i = start; i < count; i++) bulkRows.insertAdjacentHTML('beforeend', bulkRowHtml(i))
    }

    async function saveBulk() {
        const entries = []
        for (const row of bulkRows.querySelectorAll('tr')) {
            const uid = row.querySelector('[name=uid]').value
            const day = row.querySelector('[name=day]').value
            if (!uid || !day) continue
            const restriction = [...row.querySelectorAll('input[name=restriction]:checked')].map(input => input.value).join(',')
            entries.push({uid, day, restriction, note: row.querySelector('[name=note]').value})
        }
        if (entries.length === 0) { status.textContent = 'Keine vollständigen Zeilen zum Speichern.'; return }
        status.textContent = 'Kapazitäten werden gespeichert …'
        await api('/api/capacities/bulk', {method: 'POST', body: JSON.stringify({capacitiesJson: JSON.stringify(entries)})})
        bulkRows.innerHTML = ''
        renderBulkRows(3)
        await reload()
    }

    function renderList() {
        const rows = [...state.capacities].sort((a, b) => (a.day + a.uid).localeCompare(b.day + b.uid))
        listBody.innerHTML = rows.map(c => '<tr><td>' + esc(assistantName(c.uid)) + '</td><td>' + esc(fmtDay(c.day)) + '</td><td>' + esc(restrictionLabel(c.restriction)) + '</td><td>' + esc(c.note || '') + '</td><td>'
            + (canDelete(c) ? '<button type="button" data-delete="' + c.id + '">Löschen</button>' : '') + '</td></tr>').join('')
            || '<tr><td colspan="5">Noch keine Kapazitäten erfasst.</td></tr>'
    }

    document.getElementById('flz-kap-prev-month').addEventListener('click', () => { monthInput.value = shiftMonth(monthInput.value, -1); renderMonth() })
    document.getElementById('flz-kap-next-month').addEventListener('click', () => { monthInput.value = shiftMonth(monthInput.value, 1); renderMonth() })
    if (viewToggle) viewToggle.addEventListener('click', () => {
        daysAsRows = !daysAsRows
        if (store) store.setItem('flz-kap-month-orientation', daysAsRows ? 'rows' : 'columns')
        renderMonth()
    })
    monthInput.addEventListener('change', renderMonth)
    document.getElementById('flz-kap-add-row').addEventListener('click', () => renderBulkRows(bulkRows.querySelectorAll('tr').length + 1))
    const userList = document.getElementById('flz-kap-users')
    let userSearchTimer = null
    bulkRows.addEventListener('input', event => {
        const input = event.target.closest ? event.target.closest('[name=uid]') : null
        if (!input || !userList) return
        clearTimeout(userSearchTimer)
        userSearchTimer = setTimeout(async () => {
            const q = input.value.trim()
            if (!q) { userList.innerHTML = ''; return }
            try {
                const data = await api('/api/users?q=' + encodeURIComponent(q))
                userList.innerHTML = (data.users || []).map(u => '<option value="' + esc(u.uid) + '">' + esc(u.name + ' (' + u.uid + ')') + '</option>').join('')
            } catch (error) { status.textContent = error.message }
        }, 250)
    })
    const csvLink = document.getElementById('flz-kap-csv')
    if (csvLink) csvLink.href = url('/api/export.csv')
    document.getElementById('flz-kap-save').addEventListener('click', () => { saveBulk().catch(error => { status.textContent = error.message }) })
    bulkRows.addEventListener('click', event => { const button = event.target.closest('[data-row-remove]'); if (button) button.closest('tr').remove() })
    monthTable.addEventListener('click', event => {
        const button = event.target.closest('[data-cap-id]')
        if (!button || button.disabled) return
        api('/api/capacities/' + encodeURIComponent(button.dataset.capId), {method: 'DELETE'})
            .then(reload).catch(error => { status.textContent = error.message })
    })
    listBody.addEventListener('click', event => {
        const button = event.target.closest('[data-delete]')
        if (!button) return
        api('/api/capacities/' + encodeURIComponent(button.dataset.delete), {method: 'DELETE'})
            .then(reload).catch(error => { status.textContent = error.message })
    })

    reload().catch(error => { status.textContent = error.message })
})()
