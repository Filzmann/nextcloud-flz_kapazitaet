<?php

declare(strict_types=1);

namespace {

use OCA\FlzKapazitaet\Domain\CapacityWorkflow;
use OCA\FlzKapazitaet\Tests\Support\InMemoryCapacityStore;

require_once dirname(__DIR__) . '/bootstrap.php';

$fail = static function (string $message): void { throw new RuntimeException($message); };

// Routen-Vertrag: Export-Endpunkt ist GET und auf json|csv beschränkt.
$routes = require dirname(__DIR__, 2) . '/appinfo/routes.php';
$exportRoute = null;
foreach ($routes['routes'] as $route) {
    if (($route['name'] ?? '') === 'capacity#export') {
        $exportRoute = $route;
    }
}
if ($exportRoute === null || $exportRoute['verb'] !== 'GET' || ($exportRoute['requirements']['format'] ?? '') !== 'json|csv') {
    $fail('capacity#export muss GET mit Format-Anforderung json|csv sein.');
}

$store = new InMemoryCapacityStore();
$workflow = new CapacityWorkflow($store);
$workflow->create('alice', '2026-12-08', 'nacht', 'nur vormittags frei', 'alice');
$workflow->create('alice', '2026-12-09', '', 'Notiz mit "Anführungszeichen", Komma' . "\n" . 'und Umbruch', 'alice');
$workflow->create('bob', '2026-12-08', 'frueh', 'fremder Eintrag', 'bob');

// 1) JSON-Export: nur eigene Einträge, korrekte Metadaten.
$export = $workflow->export('alice', 'json');
if (($export['content_type'] ?? '') !== 'application/json; charset=utf-8' || !str_starts_with($export['filename'], 'flz_kapazitaet-export-alice-') || !str_ends_with($export['filename'], '.json')) {
    $fail('JSON-Content-Type/Dateiname falsch: ' . ($export['filename'] ?? '?'));
}
$payload = json_decode($export['content'], true);
if (!is_array($payload) || ($payload['app'] ?? '') !== 'flz_kapazitaet' || ($payload['assistant_uid'] ?? '') !== 'alice' || ($payload['count'] ?? -1) !== 2) {
    $fail('JSON-Payload muss app/assistant_uid/count korrekt gesetzt haben.');
}
$first = $payload['capacities'][0] ?? [];
if (($first['id'] ?? null) < 1 || ($first['day'] ?? '') !== '2026-12-08' || ($first['restriction'] ?? '') !== 'nacht') {
    $fail('JSON-Zeilen müssen die Kapazitätsdaten gemappt enthalten.');
}
if (str_contains($export['content'], 'fremder Eintrag')) {
    $fail('Export darf keine Fremddaten enthalten.');
}

// 2) CSV-Export: Header + escaping (Anführungszeichen, Komma, Umbruch).
$export = $workflow->export('alice', 'csv');
if (($export['content_type'] ?? '') !== 'text/csv; charset=utf-8' || !str_ends_with($export['filename'], '.csv')) {
    $fail('CSV-Content-Type/Dateiname falsch.');
}
$lines = explode("\n", $export['content']);
if (trim($lines[0]) !== 'id,assistant_uid,day,restriction,note,created_at,updated_at') {
    $fail('CSV-Header falsch: ' . $lines[0]);
}
if (!str_contains($export['content'], '"Notiz mit ""Anführungszeichen"", Komma') || !str_contains($export['content'], "und Umbruch\"")) {
    $fail('CSV-Escaping von Anführungszeichen/Komma/Umbruch fehlt.');
}
if (str_contains($export['content'], 'fremder Eintrag')) {
    $fail('CSV-Export darf keine Fremddaten enthalten.');
}

// 3) Ungültiges Format: InvalidArgumentException, Store wird nicht gelesen.
try {
    $workflow->export('alice', 'xml');
    $fail('Ungültiges Format muss InvalidArgumentException werfen.');
} catch (InvalidArgumentException $e) {
    if ($e->getMessage() !== 'Ungültiges Exportformat.') $fail('Falsche Fehlermeldung: ' . $e->getMessage());
}

// 4) Leerer Export ist valide (count 0).
$export = $workflow->export('carol', 'json');
$payload = json_decode($export['content'], true);
if (($payload['count'] ?? -1) !== 0 || $payload['capacities'] !== []) {
    $fail('Leerer Export muss count=0 und leere Liste liefern.');
}

echo 'FlzKapazitaet export tests passed' . PHP_EOL;
}
