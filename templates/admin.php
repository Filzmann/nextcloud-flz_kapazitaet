<?php
script('flz_kapazitaet', 'shared/api-client');
script('flz_kapazitaet', 'shared/l10n');
script('flz_kapazitaet', 'shared/components');
script('flz_kapazitaet', 'admin-settings');
script('flz_kapazitaet', 'admin-demo');
style('flz_kapazitaet', 'app');

$demoActive = (bool)($_['demoActive'] ?? false);
?>
<section id="flz-kapazitaet-admin" class="section" aria-labelledby="flz-kapazitaet-admin-heading">
  <h2 id="flz-kapazitaet-admin-heading"><?php p($l->t('Kapazitätsmeldungen')); ?></h2>
  <p id="flz-kapazitaet-admin-status" role="status"><?php p($l->t('Einstellungen werden geladen …')); ?></p>
  <form id="flz-kap-office-groups-form">
    <h3><?php p($l->t('Büro-Gruppen')); ?></h3>
    <p><?php p($l->t('Native Nextcloud-Gruppen (Mehrfachauswahl), deren Mitglieder alle Kapazitäten sehen und bearbeiten dürfen. Default ohne gespeicherte Konfiguration:')); ?> <strong>Buero, EB</strong>. <?php p($l->t('Leer = niemand hat Büro-Rechte (deny by default); dann darf jede Person nur ihre eigenen Kapazitäten pflegen.')); ?></p>
    <label for="flz-kap-office-groups"><?php p($l->t('Büro-Gruppen auswählen')); ?></label>
    <select id="flz-kap-office-groups" name="officeGroups" multiple size="8">
      <?php foreach (($groupOptions ?? []) as $option): ?>
        <option value="<?php p(empty($option['exists']) ? 'new:' . (string)$option['groupId'] : (string)$option['groupId']); ?>"><?php p((string)$option['label']); ?><?php if (empty($option['exists'])): ?> (<?php p($l->t('Gruppe fehlt in Nextcloud – wird beim Speichern neu angelegt')); ?>)<?php endif; ?></option>
      <?php endforeach; ?>
    </select>
    <div class="button-row flz-buttonset"><button type="submit"><?php p($l->t('Büro-Gruppen speichern')); ?></button></div>
  </form>
  <form id="flz-kap-office-delete-groups-form">
    <h3><?php p($l->t('Büro-Löschgruppen')); ?></h3>
    <p><?php p($l->t('Native Nextcloud-Gruppen (Mehrfachauswahl), deren Mitglieder fremde Kapazitäten löschen dürfen. Ohne gespeicherte Konfiguration gelten die Büro-Gruppen; explizit leer = nur eigene Kapazitäten löschbar.')); ?></p>
    <label for="flz-kap-office-delete-groups"><?php p($l->t('Büro-Löschgruppen auswählen')); ?></label>
    <select id="flz-kap-office-delete-groups" name="officeDeleteGroups" multiple size="8">
      <?php foreach (($groupOptions ?? []) as $option): ?>
        <option value="<?php p(empty($option['exists']) ? 'new:' . (string)$option['groupId'] : (string)$option['groupId']); ?>"><?php p((string)$option['label']); ?><?php if (empty($option['exists'])): ?> (<?php p($l->t('Gruppe fehlt in Nextcloud – wird beim Speichern neu angelegt')); ?>)<?php endif; ?></option>
      <?php endforeach; ?>
    </select>
    <div class="button-row flz-buttonset"><button type="submit"><?php p($l->t('Büro-Löschgruppen speichern')); ?></button></div>
  </form>
  <form id="flz-kap-retention-form">
    <h3><?php p($l->t('Aufbewahrungsfrist')); ?></h3>
    <p><?php p($l->t('Kapazitäten werden automatisch gelöscht, sobald der Kapazitätstag plus die Frist (in Tagen) abgelaufen ist. Nur Mitglieder der Gruppe „Datenschutzbeauftragte“ dürfen die Frist ändern.')); ?></p>
    <label for="flz-kap-retention-days"><?php p($l->t('Frist in Tagen (1–365, Standard 30)')); ?></label>
    <input type="number" id="flz-kap-retention-days" name="retentionDays" min="1" max="365" step="1">
    <div class="button-row flz-buttonset"><button type="submit"><?php p($l->t('Frist speichern')); ?></button></div>
  </form>
  <?php require __DIR__ . '/partials/backend/panel-demo.php'; ?>
</section>
