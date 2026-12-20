<?php
script('flz_kapazitaet','shared/api-client');
script('flz_kapazitaet','shared/l10n');
script('flz_kapazitaet','shared/app-shell');
script('flz_kapazitaet','shared/components');
script('flz_kapazitaet','app');
style('flz_kapazitaet','app');
?>
<main id="flz-kapazitaet-app" class="flz-app-shell" aria-labelledby="flz-kapazitaet-title">
<?php require __DIR__ . '/partials/frontend/header.php'; ?>
<?php require __DIR__ . '/partials/frontend/panel-month.php'; ?>
<?php require __DIR__ . '/partials/frontend/bulk-overlay.php'; ?>
<?php require __DIR__ . '/partials/frontend/panel-list.php'; ?>
</main>
