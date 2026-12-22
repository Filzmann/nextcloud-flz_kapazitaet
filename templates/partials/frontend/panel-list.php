        <button type="button" id="flz-kap-save"><?php p($l->t('Kapazitäten speichern')); ?></button>
        <button type="button" id="flz-kap-bulk-close"><?php p($l->t('Schließen')); ?></button>
      </div>
    </section>
  </dialog>
  <section id="flz-kap-dpa-section" aria-labelledby="flz-kap-dpa-title" hidden>
    <h2 id="flz-kap-dpa-title"><?php p($l->t('DPA-Absicherung (Merkmal „D“)')); ?></h2>
    <div id="flz-kap-dpa" class="flz-kap-dpa" role="status"></div>
  </section>
  <section aria-labelledby="flz-kapazitaet-list-title">
    <h2 id="flz-kapazitaet-list-title"><?php p($l->t('Erfasste Kapazitäten')); ?></h2>
    <div class="table-scroll flz-table-wrap"><table id="flz-kap-list-table" class="flz-table"><thead><tr><th><?php p($l->t('Assistenz')); ?></th><th><?php p($l->t('Tag')); ?></th><th><?php p($l->t('Einschränkung')); ?></th><th><?php p($l->t('Notiz')); ?></th><th><span class="hidden-visually"><?php p($l->t('Aktionen')); ?></span></th></tr></thead><tbody id="flz-kap-list"></tbody></table></div>
  </section>
