(function () {
    'use strict'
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
        if (!response.ok || !data.ok) throw new Error(data.error || 'Fehler bei der Anfrage.')
        return data
    }

    async function load() {
        try {
            const data = await api('/api/admin/settings')
            if (groupsInput) groupsInput.value = (data.officeGroups || []).join(', ')
            if (retentionInput) retentionInput.value = String(data.retentionDays ?? 30)
            if (retentionForm) retentionForm.classList.toggle('hidden-visually', !data.isDpo)
            if (status) status.textContent = data.isDpo ? 'Einstellungen geladen.' : 'Einstellungen geladen (Frist änderbar nur als Datenschutzbeauftragte).'
        } catch (error) { if (status) status.textContent = error.message }
    }

    if (groupsForm) groupsForm.addEventListener('submit', async event => {
        event.preventDefault()
        try {
            const data = await api('/api/admin/office-groups', {method: 'PUT', body: JSON.stringify({groups: groupsInput ? groupsInput.value : ''})})
            if (groupsInput) groupsInput.value = (data.officeGroups || []).join(', ')
            if (status) status.textContent = 'Büro-Gruppen gespeichert.'
        } catch (error) { if (status) status.textContent = error.message }
    })
    if (retentionForm) retentionForm.addEventListener('submit', async event => {
        event.preventDefault()
        try {
            const data = await api('/api/admin/retention', {method: 'PUT', body: JSON.stringify({days: retentionInput ? Number(retentionInput.value) : 30})})
            if (retentionInput) retentionInput.value = String(data.days)
            if (status) status.textContent = 'Aufbewahrungsfrist gespeichert.'
        } catch (error) { if (status) status.textContent = error.message }
    })

    load()
})()
