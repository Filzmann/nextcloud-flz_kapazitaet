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
