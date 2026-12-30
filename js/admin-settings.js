(function () {
    'use strict'
    const locale = ((window.OC && typeof OC.getLocale === 'function') ? OC.getLocale() : 'de-DE').replace('_', '-') // OC.getLocale() liefert z. B. de_DE; Intl braucht BCP-47 (de-DE)
    const l10n = window.OCA.FlzKapazitaet.Shared.l10n
    const root = document.getElementById('flz-kapazitaet-admin')
    if (!root) return
    const status = document.getElementById('flz-kapazitaet-admin-status')
    const groupsForm = document.getElementById('flz-kap-office-groups-form')
    const deleteGroupsForm = document.getElementById('flz-kap-office-delete-groups-form')
    const retentionForm = document.getElementById('flz-kap-retention-form')
    const groupsInput = document.getElementById('flz-kap-office-groups')
    const deleteGroupsInput = document.getElementById('flz-kap-office-delete-groups')
    const retentionInput = document.getElementById('flz-kap-retention-days')

    const apiClient = new window.OCA.FlzKapazitaet.Shared.api.ApiClient({appId: 'flz_kapazitaet', errorMessage: data => (data && data.error) || l10n.t('Fehler bei der Anfrage.')})
    async function api(path, options = {}) {
        const data = await apiClient.request(path, options)
        if (!data || !data.ok) throw new Error((data && data.error) || l10n.t('Fehler bei der Anfrage.'))
        return data
    }

    function applyGroupsSelection(groups, input) {
        if (!input || !input.options) return
        const selected = new Set(groups || [])
        for (const option of input.options) option.selected = selected.has(option.value)
    }

    async function load() {
        try {
            const data = await api('/api/admin/settings')
            applyGroupsSelection(data.officeGroups, groupsInput)
            applyGroupsSelection(data.officeDeleteGroups, deleteGroupsInput)
            if (retentionInput) retentionInput.value = String(data.retentionDays ?? 30)
            if (retentionForm) retentionForm.classList.toggle('hidden-visually', !data.isDpo)
            if (status) status.textContent = data.isDpo ? l10n.t('Einstellungen geladen.') : l10n.t('Einstellungen geladen (Frist änderbar nur als Datenschutzbeauftragte).')
        } catch (error) { if (status) status.textContent = error.message }
    }

    if (groupsForm) groupsForm.addEventListener('submit', async event => {
        event.preventDefault()
        try {
            const selected = groupsInput ? Array.from(groupsInput.selectedOptions || []).map(option => option.value) : []
            const data = await api('/api/admin/office-groups', {method: 'PUT', body: JSON.stringify({groups: selected.join(',')})})
            applyGroupsSelection(data.officeGroups, groupsInput)
            if (status) status.textContent = l10n.t('Büro-Gruppen gespeichert.')
        } catch (error) { if (status) status.textContent = error.message }
    })
    if (deleteGroupsForm) deleteGroupsForm.addEventListener('submit', async event => {
        event.preventDefault()
        try {
            const selected = deleteGroupsInput ? Array.from(deleteGroupsInput.selectedOptions || []).map(option => option.value) : []
            const data = await api('/api/admin/office-delete-groups', {method: 'PUT', body: JSON.stringify({groups: selected.join(',')})})
            applyGroupsSelection(data.officeDeleteGroups, deleteGroupsInput)
            if (status) status.textContent = l10n.t('Büro-Löschgruppen gespeichert.')
        } catch (error) { if (status) status.textContent = error.message }
    })
    if (retentionForm) retentionForm.addEventListener('submit', async event => {
        event.preventDefault()
        try {
            const data = await api('/api/admin/retention', {method: 'PUT', body: JSON.stringify({days: retentionInput ? Number(retentionInput.value) : 30})})
            if (retentionInput) retentionInput.value = String(data.days)
            if (status) status.textContent = l10n.t('Aufbewahrungsfrist gespeichert.')
        } catch (error) { if (status) status.textContent = error.message }
    })

    load()
})()
