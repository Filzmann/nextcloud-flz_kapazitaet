<?php

declare(strict_types=1);

namespace {

$root = dirname(__DIR__, 2);
$fail = static function (string $message): void { throw new RuntimeException($message); };

$files = [
    'service' => $root . '/lib/Service/KapazitaetDemoPackService.php',
    'command' => $root . '/lib/Command/SeedDemoCommand.php',
    'cleanupCommand' => $root . '/lib/Command/CleanupDemoCommand.php',
    'controller' => $root . '/lib/Controller/DemoAdminController.php',
    'routes' => $root . '/appinfo/routes.php',
    'info' => $root . '/appinfo/info.xml',
    'application' => $root . '/lib/AppInfo/Application.php',
    'listener' => $root . '/lib/Listener/DemoContentStateChangedListener.php',
    'adminSettings' => $root . '/lib/Settings/Admin.php',
    'adminTemplate' => $root . '/templates/admin.php',
    'demoPartial' => $root . '/templates/partials/backend/panel-demo.php',
    'adminJs' => $root . '/js/admin-demo.js',
];
$source = [];
foreach ($files as $name => $path) {
    $source[$name] = is_file($path) ? (string)file_get_contents($path) : false;
    if ($source[$name] === false) $fail("Demo-Pack unvollstaendig: {$path} fehlt.");
}

foreach (['DemoContentPackInterface', 'DemoAccountProvisioningService', 'function packId(', 'function install(', 'function cleanup(', 'function isActive(', 'function setActive(', "PACK_ID = 'flz_kapazitaet-demo'", "'demo_content_active'", 'flz-demo-kapazitaet-1', 'flz-demo-kapazitaet', '->provision(', '->cleanup(self::PACK_ID)', 'deleteForAssistant('] as $contract) {
    if (!str_contains($source['service'], $contract)) $fail("Demo-Pack-Vertrag fehlt im Service: {$contract}");
}
// CSV-Export wurde entfernt (KAP-24) — der Demo-Pack darf ihn nicht wieder einführen
foreach (['csv', 'export'] as $forbidden) {
    if (stripos($source['service'], $forbidden) !== false) $fail('Der Demo-Pack darf keinen CSV-Export verwenden.');
}
foreach (['flz_kapazitaet:demo:seed', '->install()'] as $contract) {
    if (!str_contains($source['command'], $contract)) $fail("Demo-Seed-Command-Vertrag fehlt: {$contract}");
}
foreach (['flz_kapazitaet:demo:cleanup', '->cleanup()'] as $contract) {
    if (!str_contains($source['cleanupCommand'], $contract)) $fail("Demo-Cleanup-Command-Vertrag fehlt: {$contract}");
}
foreach (['/api/admin/demo-pack/install', '/api/admin/demo-pack/cleanup', "'verb'=>'POST'"] as $contract) {
    if (!str_contains($source['routes'], $contract)) $fail("Demo-Route fehlt: {$contract}");
}
foreach (['DemoContentStateChangedEvent', 'DemoContentStateChangedListener', 'DemoContentPackInterface'] as $contract) {
    if (!str_contains($source['application'], $contract)) $fail("Registrierung in Application.php fehlt: {$contract}");
}
foreach (['DemoContentStateChangedEvent', 'setActive('] as $contract) {
    if (!str_contains($source['listener'], $contract)) $fail("Demo-Event-Listener-Vertrag fehlt: {$contract}");
}
foreach ([
    '<command>OCA\\FlzKapazitaet\\Command\\SeedDemoCommand</command>',
    '<command>OCA\\FlzKapazitaet\\Command\\CleanupDemoCommand</command>',
    '<admin>OCA\\FlzKapazitaet\\Settings\\Admin</admin>',
    '<admin-section>OCA\\FlzKapazitaet\\Settings\\AdminSection</admin-section>',
] as $contract) {
    if (!str_contains($source['info'], $contract)) $fail("info.xml-Registrierung fehlt: {$contract}");
}
foreach (['private function isAdmin()', '$this->groups->isAdmin(', 'Http::STATUS_FORBIDDEN', 'Http::STATUS_BAD_REQUEST', '$confirmed !== true', 'function install(', 'function cleanup(', 'NoAdminRequired'] as $contract) {
    if (!str_contains($source['controller'], $contract)) $fail("Admin-/CSRF-Schutz im Controller fehlt: {$contract}");
}
if (str_contains($source['controller'], 'NoCSRFRequired')) $fail('Demo-Routen dürfen CSRF nicht umgehen.');
foreach (['demoActive', 'DemoContentPackInterface'] as $contract) {
    if (!str_contains($source['adminSettings'], $contract)) $fail("Admin-Settings-Vertrag fehlt: {$contract}");
}
foreach (['partials/backend/panel-demo.php', 'demoActive', "script('flz_kapazitaet', 'admin-demo')"] as $contract) {
    if (!str_contains($source['adminTemplate'], $contract)) $fail("Demo-Adminoberflaeche im Template fehlt: {$contract}");
}
foreach (['id="flz-kap-demo-status"', 'id="flz-kap-demo-install"', 'id="flz-kap-demo-cleanup"', 'id="flz-kap-demo-confirm"', 'id="flz-kap-demo-cleanup-confirm"', 'aria-live="polite"', 'role="status"'] as $contract) {
    if (!str_contains($source['demoPartial'], $contract)) $fail("Demo-Partial fehlt: {$contract}");
}
foreach (['/api/admin/demo-pack/install', '/api/admin/demo-pack/cleanup', '{"confirmed":true}', 'requesttoken'] as $contract) {
    if (!str_contains($source['adminJs'], $contract)) $fail("Demo-Admin-JS fehlt: {$contract}");
}

echo "DemoPackContractTest: OK\n";
}
