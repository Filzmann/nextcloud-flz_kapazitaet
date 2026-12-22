<?php

declare(strict_types=1);

namespace {

use OCA\FlzDataProtection\PublicApi\V1\DataSubjectRef;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataRequest;
use OCA\FlzKapazitaet\Privacy\KapazitaetPersonalDataProvider;
use OCA\FlzKapazitaet\Privacy\KapazitaetPrivacySource;
use OCA\FlzKapazitaet\Privacy\KapazitaetProcessingMetadataProvider;

$fail = static function (string $message): void { throw new RuntimeException($message); };

$source = new class implements KapazitaetPrivacySource {
    public function forSubject(string $uid, int $limit): array {
        if ($uid !== 'alice') return [];
        return [[
            'id' => 7, 'assistant_uid' => 'alice', 'day' => '2026-11-27', 'restriction' => 'nacht',
            'note' => 'nur bis 22 Uhr', 'created_by' => 'office1', 'created_at' => '2026-11-26T10:00:00+00:00',
        ]];
    }
};

$provider = new KapazitaetPersonalDataProvider($source);
$descriptor = $provider->descriptor();
if ($descriptor->appId() !== 'flz_kapazitaet' || !$descriptor->supportsSubjectType('nextcloud-user')) $fail('Provider-Descriptor falsch.');

$request = new PersonalDataRequest(new DataSubjectRef('nextcloud-user', 'alice'), 'de', 'Auskunft', 100, []);
$page = $provider->collect($request);
if ($page->status() !== 'partial' || count($page->entries()) !== 1) $fail('Provider muss genau einen Eintrag liefern, got: ' . $page->status());
$entry = $page->entries()[0];
if ($entry->categoryId() !== 'capacity-report' || $entry->reference() !== 'capacity:7') $fail('Entry-Vertrag verletzt.');
if (!str_contains($entry->summary(), '2026-11-27') || !str_contains($entry->summary(), 'nacht')) $fail('Summary muss Tag und Einschränkung nennen.');

// Eigene Kapazität darf keine fremde Erstellerkennung offenlegen.
if (str_contains(json_encode($entry->attributes()), 'office1')) $fail('Fremde Erstellerkennung muss ausgelassen werden.');

$foreignSource = new class implements KapazitaetPrivacySource {
    public function forSubject(string $uid, int $limit): array {
        return [[
            'id' => 9, 'assistant_uid' => 'synthetic-assistant', 'day' => '2026-12-01',
            'restriction' => 'nacht', 'note' => 'private foreign note',
            'created_by' => $uid, 'created_at' => '2026-11-27T10:00:00Z',
        ]];
    }
};
$creatorPage = (new KapazitaetPersonalDataProvider($foreignSource))->collect(
    new PersonalDataRequest(new DataSubjectRef('nextcloud-user', 'synthetic-office'), 'de', 'Auskunft', 100, []),
);
if ($creatorPage->status() !== 'complete' || count($creatorPage->entries()) !== 1) $fail('Eigene Erfassungsreferenz muss erhalten bleiben.');
$creatorEntry = $creatorPage->entries()[0];
$projection = json_encode([$creatorEntry->summary(), $creatorEntry->attributes()]);
foreach (['synthetic-assistant', 'private foreign note', '2026-12-01', 'nacht'] as $foreignValue) {
    if (str_contains($projection, $foreignValue)) $fail('Erfassungsreferenz darf keine fremde Kapazität offenlegen: ' . $foreignValue);
}
if (($creatorEntry->attributes()['Erfasst von'] ?? '') !== 'synthetic-office') $fail('Eigener Bearbeitungsbezug muss enthalten sein.');

// Fremder Subject-Typ -> not_applicable; unbekannter Nutzer -> not_applicable
if ($provider->collect(new PersonalDataRequest(new DataSubjectRef('group', 'admins'), 'de', 'Auskunft', 100, []))->status() !== 'not_applicable') $fail('Nicht unterstützter Subject-Typ muss not_applicable liefern.');
if ($provider->collect(new PersonalDataRequest(new DataSubjectRef('nextcloud-user', 'bob'), 'de', 'Auskunft', 100, []))->status() !== 'not_applicable') $fail('Unbekannter Nutzer muss not_applicable liefern.');

// Eine Eintragsgrenze allein markiert nicht partial; zurückgehaltene Notizen dagegen schon.
// Partial bei Limit
$limited = $provider->collect(new PersonalDataRequest(new DataSubjectRef('nextcloud-user', 'alice'), 'de', 'Auskunft', 0 + 1, []) );
if ($limited->status() !== 'partial') $fail('Zurückgehaltene Notizinhalte müssen sichtbar partial sein.');
if (isset($entry->attributes()['Notiz'])) $fail('Ungeprüfter Freitext darf keine Drittpersonen offenlegen.');

// Processing-Katalog gegen Schema-Vertrag (Parent-Schema, wenn vorhanden)
$catalog = (new KapazitaetProcessingMetadataProvider())->catalog();
if ($catalog->appId() !== 'flz_kapazitaet' || $catalog->processingIds() !== ['capacity_reports', 'dpa_case_capacity']) $fail('Katalog muss genau die Verarbeitungen capacity_reports und dpa_case_capacity enthalten.');
$raw = json_decode((string)file_get_contents(dirname(__DIR__, 2) . '/resources/privacy-processing.json'), true, 512, JSON_THROW_ON_ERROR);
$schemaPath = dirname(__DIR__, 3) . '/docs/contracts/privacy-processing-metadata.schema.json';
if (is_file($schemaPath)) {
    $schema = json_decode((string)file_get_contents($schemaPath), true, 512, JSON_THROW_ON_ERROR);
    foreach (($schema['required'] ?? []) as $key) if (!array_key_exists($key, $raw)) $fail("Katalog verletzt Parent-Schema: Pflichtfeld $key fehlt.");
    foreach (($schema['properties']['processings']['items']['required'] ?? []) as $key) if (!array_key_exists($key, $raw['processings'][0])) $fail("Processing verletzt Parent-Schema: Pflichtfeld $key fehlt.");
}
if (($raw['processings'][0]['processing_id'] ?? '') !== 'capacity_reports') $fail('processing_id muss capacity_reports sein.');
if (str_contains((string)json_encode($raw), 'PRIVACY-DECISION-REQUIRED') === false) $fail('Offene Datenschutzentscheidungen müssen als PRIVACY-DECISION-REQUIRED ausgewiesen bleiben.');

echo "PrivacyProviderContractTest: OK\n";
}
