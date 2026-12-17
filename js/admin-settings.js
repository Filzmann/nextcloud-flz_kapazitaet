(function () {
    'use strict'
    const locale = (window.OC && typeof OC.getLocale === 'function') ? OC.getLocale() : 'de-DE'
    const translate = typeof window.t === 'function' ? window.t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)
    const root = document.getElementById('flz-kapazitaet-admin')
    if (!root) return
    const status = document.getElementById('flz-kapazitaet-admin-status')
    const groupsForm = document.getElementById('flz-kap-office-groups-form')
    const retentionForm = document.getElementById('flz-kap-retention-form')
    const groupsInput = document.getElementById('flz-kap-office-groups')
    const retentionInput = document.getElementById('flz-kap-retention-days')
    const url = path => OC.generateUrl('/apps/flz_kapazitaet' + path)

    async function api(path, options = {}) {
        const response = await fetch(url(path), {credentials: 'same-origin', headers: {'Content-Type': 'application/json', requesttoken: OC.requestToken}, ...options})
        const data = await response.json()
        if (!response.ok || !data.ok) throw new Error(data.error || translate('flz_kapazitaet', 'Fehler bei der Anfrage.'))
        return data
    }

    function applyGroupsSelection(groups) {
        if (!groupsInput || !groupsInput.options) return
        const selected = new Set(groups || [])
        for (const option of groupsInput.options) option.selected = selected.has(option.value)
    }

    async function load() {
        try {
            const data = await api('/api/admin/settings')
            applyGroupsSelection(data.officeGroups)
            if (retentionInput) retentionInput.value = String(data.retentionDays ?? 30)
            if (retentionForm) retentionForm.classList.toggle('hidden-visually', !data.isDpo)
            if (status) status.textContent = data.isDpo ? translate('flz_kapazitaet', 'Einstellungen geladen.') : translate('flz_kapazitaet', 'Einstellungen geladen (Frist änderbar nur als Datenschutzbeauftragte).')
        } catch (error) { if (status) status.textContent = error.message }
    }

    if (groupsForm) groupsForm.addEventListener('submit', async event => {
        event.preventDefault()
        try {
            const selected = groupsInput ? Array.from(groupsInput.selectedOptions || []).map(option => option.value) : []
            const data = await api('/api/admin/office-groups', {method: 'PUT', body: JSON.stringify({groups: selected.join(',')})})
            applyGroupsSelection(data.officeGroups)
            if (status) status.textContent = translate('flz_kapazitaet', 'Büro-Gruppen gespeichert.')
        } catch (error) { if (status) status.textContent = error.message }
    })
    if (retentionForm) retentionForm.addEventListener('submit', async event => {
        event.preventDefault()
        try {
            const data = await api('/api/admin/retention', {method: 'PUT', body: JSON.stringify({days: retentionInput ? Number(retentionInput.value) : 30})})
            if (retentionInput) retentionInput.value = String(data.days)
            if (status) status.textContent = translate('flz_kapazitaet', 'Aufbewahrungsfrist gespeichert.')
        } catch (error) { if (status) status.textContent = error.message }
    })

    load()
})()
