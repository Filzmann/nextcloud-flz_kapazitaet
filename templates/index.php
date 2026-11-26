<?php
script('flz_kapazitaet','app');
style('flz_kapazitaet','app');
?>
<main id="flz-kapazitaet-app" aria-labelledby="flz-kapazitaet-title">
  <div class="orgsuite-host" data-orgsuite data-suite="flz" data-current-app="flz_kapazitaet"></div>
  <header>
    <h1 id="flz-kapazitaet-title">Kapazitätsmeldungen</h1>
    <p id="flz-kapazitaet-status" role="status">Daten werden geladen …</p>
  </header>
  <section aria-labelledby="flz-kapazitaet-month-title">
    <div class="flz-kap-overview-header">
      <h2 id="flz-kapazitaet-month-title">Monatsübersicht</h2>
      <nav aria-label="Monats-Navigation" class="flz-kap-navigation">
        <button type="button" id="flz-kap-prev-month">Vorheriger Monat</button>
        <output id="flz-kap-month-label" aria-live="polite"></output>
        <label id="flz-kap-month-picker">Monat <input type="month" id="flz-kap-month"></label>
        <button type="button" id="flz-kap-next-month">Nächster Monat</button>
        <button type="button" id="flz-kap-toggle-view" aria-pressed="true">Tage als Zeilen</button>
      </nav>
    </div>
    <p class="flz-kap-legend">Badges: <strong>•</strong> alle Schichten am Tag, <strong>F</strong> früh, <strong>S</strong> spät, <strong>T</strong> Tag, <strong>N</strong> Nacht, Kombinationen z. B. <strong>F+N</strong> (früh oder Nacht). Klick auf ein Badge löscht die jeweilige Kapazität (nur eigene oder als Büro).</p>
    <div class="flz-kap-table-wrap"><table id="flz-kap-month-table" class="flz-kap-calendar"><caption>Erfasste Kapazitäten pro Assistenz und Tag</caption><thead></thead><tbody></tbody></table></div>
  </section>
  <section aria-labelledby="flz-kapazitaet-bulk-title">
    <h2 id="flz-kapazitaet-bulk-title">Kapazitäten erfassen</h2>
    <p>Mehrere Kapazitäten für eine Assistenz gleichzeitig anlegen. Keine Einschränkung angehakt bedeutet: alle Schichten an dem Tag sind anfragbar. Mehrfachauswahl (z. B. Nacht + Früh) ist möglich — die Kapazität gilt dann für alle angehakten Arten (ODER).</p>
    <datalist id="flz-kap-users"></datalist>
    <div class="table-scroll"><table id="flz-kap-bulk-table"><thead><tr><th>Assistenz</th><th>Tag</th><th>Einschränkung</th><th>Notiz</th><th><span class="hidden-visually">Zeile entfernen</span></th></tr></thead><tbody id="flz-kap-bulk-rows"></tbody></table></div>
    <div class="button-row">
      <button type="button" id="flz-kap-add-row">+ Zeile hinzufügen</button>
      <button type="button" id="flz-kap-save">Kapazitäten speichern</button>
    </div>
  </section>
  <section aria-labelledby="flz-kapazitaet-list-title">
    <h2 id="flz-kapazitaet-list-title">Erfasste Kapazitäten</h2>
    <p><a class="button" id="flz-kap-csv" href="#">CSV exportieren</a> <span class="flz-kap-legend">Export enthält genau die hier sichtbaren Kapazitäten (eigene bzw. als Büro alle).</span></p>
    <div class="table-scroll"><table id="flz-kap-list-table"><thead><tr><th>Assistenz</th><th>Tag</th><th>Einschränkung</th><th>Notiz</th><th><span class="hidden-visually">Aktionen</span></th></tr></thead><tbody id="flz-kap-list"></tbody></table></div>
  </section>
</main>
