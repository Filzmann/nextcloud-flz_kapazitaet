<?php

declare(strict_types=1);

/**
 * DC-01 Demo-Pack: Admin-Sektion mit Statusanzeige und Install-/Cleanup-Buttons.
 * Wird aus templates/admin.php via Template-Variable $_['demoActive'] eingebunden.
 */

$demoActive = (bool)($_['demoActive'] ?? false);
?>
<section class="flz-kap-demo-panel" aria-labelledby="flz-kap-demo-heading">
    <h3 id="flz-kap-demo-heading"><?php p($l->t('Demo-Pack')); ?></h3>
    <p><?php p($l->t('Das Pack legt vier synthetische Demo-Kapazitäten des Demokontos flz-demo-kapazitaet-1 (Gruppe flz-demo-kapazitaet) im kommenden Monat an. Es wird ausschließlich nach dieser ausdrücklichen Bestätigung installiert.')); ?></p>
    <p><?php p($l->t('Fremde Konten und Gruppen werden vor der ersten Änderung abgewiesen und beim Aufräumen nicht berührt.')); ?></p>
    <p id="flz-kap-demo-status" role="status" aria-live="polite"><?php p($demoActive ? $l->t('Demo-Pack ist aktiv.') : $l->t('Demo-Pack ist nicht aktiv.')); ?></p>
    <p id="flz-kap-demo-notice" role="status" aria-live="polite" hidden></p>
    <p>
        <label for="flz-kap-demo-confirm"><input id="flz-kap-demo-confirm" type="checkbox"> <?php p($l->t('Ich bestätige die Installation synthetischer Demodaten.')); ?></label>
    </p>
    <p>
        <button id="flz-kap-demo-install" type="button" class="primary" disabled><?php p($l->t('Demo-Pack installieren')); ?></button>
    </p>
    <p>
        <label for="flz-kap-demo-cleanup-confirm"><input id="flz-kap-demo-cleanup-confirm" type="checkbox"> <?php p($l->t('Ich bestätige die Entfernung der synthetischen Demodaten.')); ?></label>
    </p>
    <p>
        <button id="flz-kap-demo-cleanup" type="button" disabled><?php p($l->t('Demo-Pack entfernen')); ?></button>
    </p>
</section>
