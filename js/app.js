(function () {
    'use strict'
    const locale = ((window.OC && typeof OC.getLocale === 'function') ? OC.getLocale() : 'de-DE').replace('_', '-') // OC.getLocale() liefert z. B. de_DE; Intl braucht BCP-47 (de-DE)
    const l10n = window.OCA.FlzKapazitaet.Shared.l10n
    const root = document.getElementById('flz-kapazitaet-app')
    if (!root) return
    const status = document.getElementById('flz-kapazitaet-status')
    const monthInput = document.getElementById('flz-kap-month')
    const monthLabel = document.getElementById('flz-kap-month-label')
    const monthTable = document.getElementById('flz-kap-month-table')
    const viewToggle = document.getElementById('flz-kap-toggle-view')
    const bulkDialog = document.getElementById('flz-kap-bulk-dialog')
    const uidInput = document.getElementById('flz-kap-bulk-uid')
    const uidSuggestions = document.getElementById('flz-kap-bulk-suggestions')
    const bulkRows = document.getElementById('flz-kap-bulk-rows')
    const listBody = document.getElementById('flz-kap-list')
    const dpaSection = document.getElementById('flz-kap-dpa-section')
    const dpaBody = document.getElementById('flz-kap-dpa')

    const esc = value => String(value ?? '').replace(/[&<>"']/g, character => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot', "'": '&#039;'}[character]))
    const pad = n => String(n).padStart(2, '0')
    const tz = () => String(state.timezone || 'UTC')
    const tzParts = date => { const p = {}; for (const part of new Intl.DateTimeFormat('en-US', {timeZone: tz(), hourCycle: 'h23', year: 'numeric', month: '2-digit', day: '2-digit'}).formatToParts(date)) p[part.type] = part.value; return {year: Number(p.year), month: Number(p.month), day: Number(p.day)} }
    const todayMonth = () => { const p = tzParts(new Date()); return p.year + '-' + pad(p.month) }
    const monthDays = ym => { const [y, m] = ym.split('-').map(Number); const last = new Date(Date.UTC(y, m, 0)).getUTCDate(); const days = []; for (let d = 1; d <= last; d++) days.push(y + '-' + pad(m) + '-' + pad(d)); return days }
    const shiftMonth = (ym, delta) => { const [y, m] = ym.split('-').map(Number); const d = new Date(Date.UTC(y, m - 1 + delta, 1)); return d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1) }
    const RESTRICTIONS = [['', l10n.t('alle Schichten')], ['frueh', l10n.t('Früh')], ['spaet', l10n.t('Spät')], ['tag', l10n.t('Tag')], ['nacht', l10n.t('Nacht')]]
    // Einschränkung ist eine Komma-Liste (ODER): '' = alle Schichten, sonst z. B. 'frueh,nacht'
    const restrictionLabel = r => r === '' ? l10n.t('alle Schichten') : String(r).split(',').map(p => (RESTRICTIONS.find(item => item[0] === p) || ['', p])[1]).join(' + ')
    const badgeLabel = r => r === '' ? '•' : String(r).split(',').map(p => ({frueh: 'F', spaet: 'S', tag: 'T', nacht: 'N'})[p] || p).join('+')
    const assistantName = uid => (state.assistants.find(a => a.uid === uid) || {}).name || uid
    const fmtDay = iso => { const [y, m, d] = iso.split('-'); return d + '.' + m + '.' + y }
    const dayDate = iso => { const [y, m, d] = iso.split('-').map(Number); return new Date(Date.UTC(y, m - 1, d)) }
    const isWeekend = iso => { const dow = dayDate(iso).getUTCDay(); return dow === 0 || dow === 6 }
    const fmtDayHeader = iso => new Intl.DateTimeFormat(locale, {timeZone: tz(), weekday: 'short', day: '2-digit', month: '2-digit'}).format(dayDate(iso))
    const fmtDayTitle = iso => new Intl.DateTimeFormat(locale, {timeZone: tz(), weekday: 'long', day: '2-digit', month: 'long', year: 'numeric'}).format(dayDate(iso))
    const monthTitle = ym => { const [y, m] = ym.split('-').map(Number); return new Intl.DateTimeFormat(locale, {timeZone: tz(), month: 'long', year: 'numeric'}).format(new Date(Date.UTC(y, m - 1, 1))) }
    const canDelete = cap => Boolean(state.officeDelete ?? state.office) || cap.mine

    let state = {uid: null, office: false, timezone: 'UTC', assistants: [], capacities: []}
    let bulkInitialized = false
    // Default wie flzcalendar-Grunddarstellung: Tage als Zeilen (eine Zeile pro Tag, Spalten = Assistenzen)
    const store = typeof localStorage !== 'undefined' ? localStorage : null
    let daysAsRows = !store || store.getItem('flz-kap-month-orientation') !== 'columns'

    const apiClient = new window.OCA.FlzKapazitaet.Shared.api.ApiClient({appId: 'flz_kapazitaet', errorMessage: data => (data && data.error) || l10n.t('Fehler bei der Anfrage.')})
    async function api(path, options = {}) {
        const data = await apiClient.request(path, options)
        if (!data || !data.ok) throw new Error((data && data.error) || l10n.t('Fehler bei der Anfrage.'))
        return data
    }

    async function reload() {
        status.textContent = l10n.t('Daten werden geladen …')
        state = await api('/api/state')
        if (!state.assistants.some(a => a.uid === state.uid)) state.assistants.unshift({uid: state.uid, name: assistantName(state.uid) + ' (ich)'})
        state.assistants.sort((a, b) => a.name.localeCompare(b.name, locale.split('-')[0]))
        if (!monthInput.value) monthInput.value = todayMonth()
        if (!bulkInitialized) { bulkInitialized = true; renderBulkRows(3) }
        if (uidInput && !uidInput.value && !state.office) { uidInput.value = state.uid; uidPreset = true }
        renderMonth()
        renderList()
        renderDpa()
        status.textContent = state.office ? l10n.t('Büro-Ansicht: alle Kapazitäten sichtbar.') : l10n.t('Nur eigene Kapazitäten sichtbar.')
    }

    function badgeButton(c, day) {
        return '<button type="button" class="flz-kap-badge' + (c.restriction === 'nacht' || c.restriction.includes('nacht') ? ' flz-kap-badge-n' : '') + '" data-cap-id="' + c.id + '" title="' + esc(fmtDay(day) + ' – ' + restrictionLabel(c.restriction) + (c.note ? ' – ' + c.note : '')) + '"' + (canDelete(c) ? '' : ' disabled') + '>' + esc(badgeLabel(c.restriction)) + '</button>'
    }

    // Name steht direkt in der Zelle: ein Eintrag pro Kapazität als „Name + Badge“, damit eine Spalte die Kapazitäten verschiedener Assistenzen halten kann
    function dayEntries(day, byUidDay) {
        const parts = []
        for (const a of state.assistants) {
            for (const c of (byUidDay[a.uid + '|' + day] || [])) {
                parts.push('<span class="flz-kap-entry"><span class="flz-kap-entry-name">' + esc(a.name) + '</span> ' + badgeButton(c, day) + '</span>')
            }
        }
        return parts.join(' ')
    }

    function renderMonth() {
        const ym = monthInput.value
        const days = monthDays(ym)
        const byUidDay = {}
        for (const cap of state.capacities) { (byUidDay[cap.uid + '|' + cap.day] = byUidDay[cap.uid + '|' + cap.day] || []).push(cap) }
        if (monthLabel) monthLabel.textContent = monthTitle(ym)
        if (viewToggle) {
            viewToggle.textContent = daysAsRows ? l10n.t('Tage als Zeilen') : l10n.t('Tage als Spalten')
            viewToggle.setAttribute('aria-pressed', daysAsRows ? 'true' : 'false')
        }
        if (daysAsRows) renderMonthRows(days, byUidDay)
        else renderMonthColumns(days, byUidDay)
    }

    // Default: eine Zeile pro Tag, eine Kapazitäten-Spalte mit Name in der Zelle
    function renderMonthRows(days, byUidDay) {
        monthTable.querySelector('thead').innerHTML = '<tr><th scope="col">' + l10n.t('Tag') + '</th><th scope="col">' + l10n.t('Kapazitäten') + '</th></tr>'
        monthTable.querySelector('tbody').innerHTML = days.map(d => '<tr><th scope="row"' + (isWeekend(d) ? ' class="flz-kap-weekend"' : '') + ' title="' + esc(fmtDayTitle(d)) + '">' + esc(fmtDayHeader(d)) + '</th>'
            + '<td class="flz-kap-day' + (isWeekend(d) ? ' flz-kap-weekend' : '') + '">' + dayEntries(d, byUidDay) + '</td>'
            + '</tr>').join('')
    }

    // Umschaltbar: eine Zeile (alle Assistenzen), eine Spalte pro Tag (Darstellung wie flzcalendar)
    function renderMonthColumns(days, byUidDay) {
        monthTable.querySelector('thead').innerHTML = '<tr><th scope="col">' + l10n.t('Kapazitäten') + '</th>' + days.map(d => '<th scope="col"' + (isWeekend(d) ? ' class="flz-kap-weekend"' : '') + ' title="' + esc(fmtDayTitle(d)) + '">' + esc(fmtDayHeader(d)) + '</th>').join('') + '</tr>'
        monthTable.querySelector('tbody').innerHTML = '<tr><th scope="row">' + l10n.t('Alle Assistenzen') + '</th>'
            + days.map(d => '<td class="flz-kap-day' + (isWeekend(d) ? ' flz-kap-weekend' : '') + '">' + dayEntries(d, byUidDay) + '</td>').join('')
            + '</tr>'
    }

    function bulkRowHtml(index) {
        // Einschränkung als Checkboxen: keine Auswahl = alle Schichten des Tages; Mehrfachauswahl (z. B. Nacht + Früh) wird als Komma-Liste gesendet
        const restrictionBoxes = RESTRICTIONS.slice(1).map(r => '<label class="flz-kap-restrict"><input type="checkbox" name="restriction" value="' + r[0] + '"> ' + esc(r[1]) + '</label>').join('')
        // Zeilen ohne Assistenz-Feld: die Assistenz wird einmalig oben im Formular (flz-kap-bulk-uid) gewählt und gilt für alle Zeilen
        return '<tr><td><input name="day" type="date" required aria-label="' + l10n.t('Tag Zeile {index}', {index: index + 1}) + '"></td>'
            + '<td class="flz-kap-restriction-cell"><fieldset class="flz-kap-restriction-boxes"><legend class="hidden-visually">Einschränkung Zeile ' + (index + 1) + ' (keine Auswahl = alle Schichten)</legend>' + restrictionBoxes + '</fieldset></td>'
            + '<td><input name="note" maxlength="500" aria-label="' + l10n.t('Notiz Zeile {index}', {index: index + 1}) + '"></td>'
            + '<td><button type="button" data-row-remove aria-label="' + l10n.t('Zeile {index} entfernen', {index: index + 1}) + '">' + l10n.t('Entfernen') + '</button></td></tr>'
    }

    function renderBulkRows(count) {
        const start = bulkRows.querySelectorAll('tr').length
        for (let i = start; i < count; i++) bulkRows.insertAdjacentHTML('beforeend', bulkRowHtml(i))
    }

    async function saveBulk() {
        // eine Assistenz für alle Zeilen, gewählt über das Suchfeld oben im Overlay
        const uid = uidInput ? uidInput.value.trim() : ''
        if (!uid) { status.textContent = l10n.t('Bitte zuerst eine Assistenz über das Suchfeld auswählen.'); return }
        const entries = []
        for (const row of bulkRows.querySelectorAll('tr')) {
            const day = row.querySelector('[name=day]').value
            if (!day) continue
            const restriction = [...row.querySelectorAll('input[name=restriction]:checked')].map(input => input.value).join(',')
            entries.push({uid, day, restriction, note: row.querySelector('[name=note]').value})
        }
        if (entries.length === 0) { status.textContent = l10n.t('Keine vollständigen Zeilen zum Speichern.'); return }
        status.textContent = l10n.t('Kapazitäten werden gespeichert …')
        await api('/api/capacities/bulk', {method: 'POST', body: JSON.stringify({capacitiesJson: JSON.stringify(entries)})})
        bulkRows.innerHTML = ''
        renderBulkRows(3)
        await reload()
        if (bulkDialog) bulkDialog.close()
    }

    function dpaSecurityText(security) {
        const hours = security.hours_hundredths !== null && security.hours_hundredths !== undefined ? (security.hours_hundredths / 100).toFixed(2) + ' h' : null
        const gross = security.gross_cents !== null && security.gross_cents !== undefined ? (security.gross_cents / 100).toFixed(2) + ' €' : null
        return [security.type === 'hours' ? l10n.t('Stunden-Absicherung') : l10n.t('Bruttolohn-Absicherung'), hours, gross].filter(v => v !== null).join(', ')
    }

    function renderDpa() {
        if (!dpaSection || !dpaBody) return
        const dpa = state.dpa
        if (!dpa || !Array.isArray(dpa.cases) || dpa.cases.length === 0) { dpaSection.hidden = true; dpaBody.innerHTML = ''; return }
        const total = (dpa.capacity_hundredths_total / 100).toFixed(2)
        const planned = ((dpa.planned_hundredths || 0) / 100).toFixed(2)
        const remaining = ((dpa.remaining_hundredths ?? dpa.capacity_hundredths_total) / 100).toFixed(2)
        const items = dpa.cases.map(c => '<li><span class="flz-kap-dpa-badge">D</span> ' + l10n.t('Fall') + ' #' + c.case_id + ' (' + esc(c.employee_group) + ', ' + esc(c.status) + '): ' + esc(dpaSecurityText(c.security)) + ' — ' + l10n.t('Kapazität') + ' ' + (c.capacity_hundredths / 100).toFixed(2) + ' h</li>').join('')
        dpaBody.innerHTML = '<p class="flz-kap-dpa-total">' + esc(l10n.t('Gesamtkapazität aus DPA-Absicherung:')) + ' <strong>' + esc(total) + ' h</strong></p>'
            + '<p class="flz-kap-dpa-planned">' + esc(l10n.t('Bereits geplant (laufender Monat):')) + ' <strong>' + esc(planned) + ' h</strong> — ' + esc(l10n.t('Verbleibende Kapazität:')) + ' <strong>' + esc(remaining) + ' h</strong></p>'
            + '<ul class="flz-kap-dpa-list">' + items + '</ul>'
        dpaSection.hidden = false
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
    // Assistenz-Suchfeld (einmalig im Overlay): Eingabe -> debounced GET /api/users -> eine Vorschlagliste
    let userSearchTimer = null
    let uidPreset = false
    const closeSuggestions = () => {
        if (uidSuggestions) { uidSuggestions.innerHTML = ''; uidSuggestions.hidden = true }
        if (uidInput) uidInput.setAttribute('aria-expanded', 'false')
    }
    if (uidInput && uidSuggestions) {
        uidInput.addEventListener('input', () => {
            uidPreset = false
            clearTimeout(userSearchTimer)
            userSearchTimer = setTimeout(async () => {
                const q = uidInput.value.trim()
                if (!q) { closeSuggestions(); return }
                try {
                    const data = await api('/api/users?q=' + encodeURIComponent(q))
                    const users = data.users || []
                    const hints = data.hints || {}
                    const hintOf = uid => hints[uid] || null
                    const hintHtml = h => {
                        if (!h) return ''
                        const parts = []
                        if (h.entryDate) parts.push(l10n.t('neu seit {date}', {date: fmtDay(h.entryDate)}))
                        if (h.team) parts.push(l10n.t('Team {team}', {team: h.team}))
                        if (h.dpa) parts.push('DPA')
                        return parts.length ? ' <span class="flz-kap-hint">' + parts.map(esc).join(' · ') + '</span>' : ''
                    }
                    // Sortierung: Neu-Einsteiger (neuestes Einstiegsdatum) vorn, dann Team im Büro, dann Name
                    const rank = u => { const h = hintOf(u.uid); return h && h.entryDate ? 0 : (h && h.team ? 1 : 2) }
                    const entryOf = u => (hintOf(u.uid) || {}).entryDate || ''
                    const sorted = [...users].sort((a, b) => rank(a) - rank(b) || (entryOf(b) < entryOf(a) ? -1 : entryOf(b) > entryOf(a) ? 1 : 0) || a.name.localeCompare(b.name, locale.split('-')[0]))
                    uidSuggestions.innerHTML = sorted.map(u => '<li role="option" data-uid="' + esc(u.uid) + '">' + esc(u.name + ' (' + u.uid + ')') + hintHtml(hintOf(u.uid)) + '</li>').join('')
                    if (data.truncated) uidSuggestions.innerHTML += '<li class="flz-kap-truncated" aria-disabled="true">' + l10n.t('… weitere Treffer — bitte Suche eingrenzen') + '</li>'
                    uidSuggestions.hidden = users.length === 0
                    uidInput.setAttribute('aria-expanded', users.length > 0 ? 'true' : 'false')
                } catch (error) { status.textContent = error.message }
            }, 250)
        })
        uidSuggestions.addEventListener('click', event => {
            const option = event.target.closest ? event.target.closest('[role=option]') : null
            if (!option) return
            uidInput.value = option.dataset.uid || ''
            uidPreset = false
            closeSuggestions()
        })
        // Automatische Vorgabe (eigene UID ohne Büro-Recht) verschwindet beim Klick/Fokus, damit die Suche nutzbar ist; bewusst gewählte Werte bleiben erhalten
        const clearUidPreset = () => { if (uidPreset) { uidPreset = false; uidInput.value = '' } }
        uidInput.addEventListener('focus', clearUidPreset)
        uidInput.addEventListener('click', clearUidPreset)
        uidInput.addEventListener('keydown', event => {
            if (uidSuggestions.hidden) return
            const options = [...uidSuggestions.querySelectorAll('[role=option]')]
            if (!options.length) return
            let active = options.findIndex(option => option.classList.contains('active'))
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault()
                options.forEach(option => option.classList.remove('active'))
                active = event.key === 'ArrowDown' ? (active + 1) % options.length : (active - 1 + options.length) % options.length
                options[active].classList.add('active')
            } else if (event.key === 'Enter' && active >= 0) {
                event.preventDefault()
                uidInput.value = options[active].dataset.uid || ''
                uidPreset = false
                closeSuggestions()
            } else if (event.key === 'Escape') {
                closeSuggestions()
            }
        })
    }
    document.getElementById('flz-kap-save').addEventListener('click', () => { saveBulk().catch(error => { status.textContent = error.message }) })
    // Öffnet ein <dialog> zuverlässig: andere offene Dialoge werden geschlossen und ein
    // bereits offener Dialog wird nicht erneut per showModal() geöffnet (wirft sonst z. B. in
    // Safari/Firefox InvalidStateError und der Klick reagiert nicht).
    const openDialog = target => {
        if (!target) return
        document.querySelectorAll('dialog[open]').forEach(open => { if (open !== target && typeof open.close === 'function') open.close() })
        if (!target.open && typeof target.showModal === 'function') target.showModal()
    }
    // Erfassungs-Overlay: Plus-Button oberhalb der Tabelle öffnet es, Schließen/Backdrop-Klick schließen es
    const openBulkButton = document.getElementById('flz-kap-open-bulk')
    if (openBulkButton && bulkDialog) openBulkButton.addEventListener('click', () => openDialog(bulkDialog))
    const bulkCloseButton = document.getElementById('flz-kap-bulk-close')
    if (bulkCloseButton && bulkDialog) bulkCloseButton.addEventListener('click', () => bulkDialog.close())
    if (bulkDialog) bulkDialog.addEventListener('click', event => { if (event.target === bulkDialog) bulkDialog.close() })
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
