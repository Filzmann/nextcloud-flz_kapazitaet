<?php
script('flz_kapazitaet', 'admin-settings');
style('flz_kapazitaet', 'app');
?>
<section id="flz-kapazitaet-admin" class="section" aria-labelledby="flz-kapazitaet-admin-heading">
  <h2 id="flz-kapazitaet-admin-heading">Kapazitätsmeldungen</h2>
  <p id="flz-kapazitaet-admin-status" role="status">Einstellungen werden geladen …</p>
  <form id="flz-kap-office-groups-form">
    <h3>Büro-Gruppen</h3>
    <p>Native Nextcloud-Gruppen (kommagetrennt), deren Mitglieder alle Kapazitäten sehen und bearbeiten dürfen. Default ohne gespeicherte Konfiguration: <strong>Büromitarbeiterinnen, Einsatzbegleitungen</strong>. Leer = niemand hat Büro-Rechte (deny by default); dann darf jede Person nur ihre eigenen Kapazitäten pflegen.</p>
    <label for="flz-kap-office-groups">Gruppen-IDs</label>
    <input type="text" id="flz-kap-office-groups" name="officeGroups" placeholder="Büromitarbeiterinnen, Einsatzbegleitungen" autocomplete="off">
    <div class="button-row"><button type="submit">Büro-Gruppen speichern</button></div>
  </form>
  <form id="flz-kap-retention-form">
    <h3>Aufbewahrungsfrist</h3>
    <p>Kapazitäten werden automatisch gelöscht, sobald der Kapazitätstag plus die Frist (in Tagen) abgelaufen ist. Nur Mitglieder der Gruppe „Datenschutzbeauftragte“ dürfen die Frist ändern.</p>
    <label for="flz-kap-retention-days">Frist in Tagen (1–365, Standard 30)</label>
    <input type="number" id="flz-kap-retention-days" name="retentionDays" min="1" max="365" step="1">
    <div class="button-row"><button type="submit">Frist speichern</button></div>
  </form>
</section>
