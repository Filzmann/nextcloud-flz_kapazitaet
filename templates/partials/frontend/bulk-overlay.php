    <p><button type="button" id="flz-kap-open-bulk" aria-haspopup="dialog">+ <?php p($l->t('Neue Kapazität')); ?></button></p>
    <div class="flz-kap-table-wrap flz-table-wrap"><table id="flz-kap-month-table" class="flz-kap-calendar flz-table"><caption><?php p($l->t('Erfasste Kapazitäten pro Tag (Name der Assistenz in der Zelle)')); ?></caption><thead></thead><tbody></tbody></table></div>
  </section>
  <dialog id="flz-kap-bulk-dialog" aria-labelledby="flz-kapazitaet-bulk-title">
    <section aria-labelledby="flz-kapazitaet-bulk-title">
      <h2 id="flz-kapazitaet-bulk-title"><?php p($l->t('Kapazitäten erfassen')); ?></h2>
      <p><?php p($l->t('Mehrere Kapazitäten für eine Assistenz gleichzeitig anlegen: Assistenz einmal oben über das Suchfeld wählen, darunter beliebig viele Zeilen (Tag, Einschränkung, Notiz) mit „+ Zeile hinzufügen“. Keine Einschränkung angehakt bedeutet: alle Schichten an dem Tag sind anfragbar. Mehrfachauswahl (z. B. Nacht + Früh) ist möglich — die Kapazität gilt dann für alle angehakten Arten (ODER).')); ?></p>
      <div class="flz-kap-bulk-uid"><label for="flz-kap-bulk-uid"><?php p($l->t('Assistenz')); ?></label><input id="flz-kap-bulk-uid" name="uid" type="search" role="combobox" aria-expanded="false" aria-controls="flz-kap-bulk-suggestions" autocomplete="off" required placeholder="<?php p($l->t('Assistenz suchen …')); ?>"><ul id="flz-kap-bulk-suggestions" class="flz-kap-suggestions" role="listbox" aria-label="<?php p($l->t('Assistenz-Vorschläge')); ?>" hidden></ul></div>
      <div class="table-scroll flz-table-wrap"><table id="flz-kap-bulk-table" class="flz-table"><thead><tr><th><?php p($l->t('Tag')); ?></th><th><?php p($l->t('Einschränkung')); ?></th><th><?php p($l->t('Notiz')); ?></th><th><span class="hidden-visually"><?php p($l->t('Zeile entfernen')); ?></span></th></tr></thead><tbody id="flz-kap-bulk-rows"></tbody></table></div>
      <div class="button-row">
        <button type="button" id="flz-kap-add-row">+ <?php p($l->t('Zeile hinzufügen')); ?></button>
