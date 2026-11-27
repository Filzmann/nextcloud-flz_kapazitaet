<?php
script('flz_kapazitaet','app');
style('flz_kapazitaet','app');
?>
<main id="flz-kapazitaet-app" aria-labelledby="flz-kapazitaet-title">
  <div class="orgsuite-host" data-orgsuite data-suite="flz" data-current-app="flz_kapazitaet"></div>
  <header>
    <h1 id="flz-kapazitaet-title"><?php p($l->t('Kapazitätsmeldungen')); ?></h1>
    <p id="flz-kapazitaet-status" role="status"><?php p($l->t('Daten werden geladen …')); ?></p>
  </header>
  <section aria-labelledby="flz-kapazitaet-month-title">
    <div class="flz-kap-overview-header">
      <h2 id="flz-kapazitaet-month-title"><?php p($l->t('Monatsübersicht')); ?></h2>
      <nav aria-label="<?php p($l->t('Monats-Navigation')); ?>" class="flz-kap-navigation">
        <button type="button" id="flz-kap-prev-month"><?php p($l->t('Vorheriger Monat')); ?></button>
        <output id="flz-kap-month-label" aria-live="polite"></output>
        <label id="flz-kap-month-picker"><?php p($l->t('Monat')); ?> <input type="month" id="flz-kap-month"></label>
        <button type="button" id="flz-kap-next-month"><?php p($l->t('Nächster Monat')); ?></button>
        <button type="button" id="flz-kap-toggle-view" aria-pressed="true"><?php p($l->t('Tage als Zeilen')); ?></button>
      </nav>
    </div>
    <p class="flz-kap-legend"><?php p($l->t('Badges:')); ?> <strong>•</strong> <?php p($l->t('alle Schichten am Tag,')); ?> <strong>F</strong> <?php p($l->t('früh,')); ?> <strong>S</strong> <?php p($l->t('spät,')); ?> <strong>T</strong> <?php p($l->t('Tag,')); ?> <strong>N</strong> <?php p($l->t('Nacht,')); ?> <?php p($l->t('Kombinationen z. B.')); ?> <strong>F+N</strong> <?php p($l->t('(früh oder Nacht). Der Name der Assistenz steht direkt in der Zelle, eine Spalte genügt für alle Assistenzen. Klick auf ein Badge löscht die jeweilige Kapazität (nur eigene oder als Büro).')); ?></p>
    <p><button type="button" id="flz-kap-open-bulk" aria-haspopup="dialog">+ <?php p($l->t('Neue Kapazität')); ?></button></p>
    <div class="flz-kap-table-wrap"><table id="flz-kap-month-table" class="flz-kap-calendar"><caption><?php p($l->t('Erfasste Kapazitäten pro Tag (Name der Assistenz in der Zelle)')); ?></caption><thead></thead><tbody></tbody></table></div>
  </section>
  <dialog id="flz-kap-bulk-dialog" aria-labelledby="flz-kapazitaet-bulk-title">
    <section aria-labelledby="flz-kapazitaet-bulk-title">
      <h2 id="flz-kapazitaet-bulk-title"><?php p($l->t('Kapazitäten erfassen')); ?></h2>
      <p><?php p($l->t('Mehrere Kapazitäten für eine Assistenz gleichzeitig anlegen: Assistenz einmal oben über das Suchfeld wählen, darunter beliebig viele Zeilen (Tag, Einschränkung, Notiz) mit „+ Zeile hinzufügen“. Keine Einschränkung angehakt bedeutet: alle Schichten an dem Tag sind anfragbar. Mehrfachauswahl (z. B. Nacht + Früh) ist möglich — die Kapazität gilt dann für alle angehakten Arten (ODER).')); ?></p>
      <div class="flz-kap-bulk-uid"><label for="flz-kap-bulk-uid"><?php p($l->t('Assistenz')); ?></label><input id="flz-kap-bulk-uid" name="uid" type="search" role="combobox" aria-expanded="false" aria-controls="flz-kap-bulk-suggestions" autocomplete="off" required placeholder="<?php p($l->t('Assistenz suchen …')); ?>"><ul id="flz-kap-bulk-suggestions" class="flz-kap-suggestions" role="listbox" aria-label="<?php p($l->t('Assistenz-Vorschläge')); ?>" hidden></ul></div>
      <div class="table-scroll"><table id="flz-kap-bulk-table"><thead><tr><th><?php p($l->t('Tag')); ?></th><th><?php p($l->t('Einschränkung')); ?></th><th><?php p($l->t('Notiz')); ?></th><th><span class="hidden-visually"><?php p($l->t('Zeile entfernen')); ?></span></th></tr></thead><tbody id="flz-kap-bulk-rows"></tbody></table></div>
      <div class="button-row">
        <button type="button" id="flz-kap-add-row">+ <?php p($l->t('Zeile hinzufügen')); ?></button>
        <button type="button" id="flz-kap-save"><?php p($l->t('Kapazitäten speichern')); ?></button>
        <button type="button" id="flz-kap-bulk-close"><?php p($l->t('Schließen')); ?></button>
      </div>
    </section>
  </dialog>
  <section aria-labelledby="flz-kapazitaet-list-title">
    <h2 id="flz-kapazitaet-list-title"><?php p($l->t('Erfasste Kapazitäten')); ?></h2>
    <p><a class="button" id="flz-kap-csv" href="#"><?php p($l->t('CSV exportieren')); ?></a> <span class="flz-kap-legend"><?php p($l->t('Export enthält genau die hier sichtbaren Kapazitäten (eigene bzw. als Büro alle).')); ?></span></p>
    <div class="table-scroll"><table id="flz-kap-list-table"><thead><tr><th><?php p($l->t('Assistenz')); ?></th><th><?php p($l->t('Tag')); ?></th><th><?php p($l->t('Einschränkung')); ?></th><th><?php p($l->t('Notiz')); ?></th><th><span class="hidden-visually"><?php p($l->t('Aktionen')); ?></span></th></tr></thead><tbody id="flz-kap-list"></tbody></table></div>
  </section>
</main>
