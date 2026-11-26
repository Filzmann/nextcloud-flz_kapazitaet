<?php

declare(strict_types=1);

namespace {

use OCA\FlzKapazitaet\Domain\CapacityWorkflow;
use OCA\FlzKapazitaet\Tests\Support\InMemoryCapacityStore;

$store = new InMemoryCapacityStore();
$workflow = new CapacityWorkflow($store);
$fail = static function (string $message): void { throw new RuntimeException($message); };

// Gültiges Anlegen
$row = $workflow->create('alice', '2026-11-27', 'nacht', 'nur vormittags frei', 'office1');
if ($row['assistant_uid'] !== 'alice' || $row['restriction'] !== 'nacht' || $row['created_by'] !== 'office1') $fail('Anlegen übernimmt Felder nicht korrekt.');
if (($store->get($row['id'])['day'] ?? null) instanceof DateTimeImmutable === false) $fail('Tag muss als DateTimeImmutable gespeichert werden.');

// Leer = alle, Notiz leer -> null
$row2 = $workflow->create('alice', '2026-11-28', '', '', 'alice');
if ($row2['restriction'] !== '' || $row2['note'] !== null) $fail('Leere Einschränkung/Notiz müssen normalisiert werden.');

// Ungültige Eingaben
foreach ([['alice', '2026-02-31', '', ''], ['alice', '27.11.2026', '', ''], ['alice', '2026-11-27', 'FRÜH', ''], ['alice', '2026-11-27', 'alles', ''], ['', '2026-11-27', '', ''], ['alice', '2026-11-27', '', str_repeat('x', 501)]] as $i => $case) {
    try { $workflow->create($case[0], $case[1], $case[2], $case[3], 'office1'); $fail("Ungültiger Fall $i wurde nicht abgelehnt."); }
    catch (InvalidArgumentException) {}
}
// Groß-/Kleinschreibung der Einschränkung wird normalisiert
$row3 = $workflow->create('bob', '2026-11-27', ' NACHT ', '', 'bob');
if ($row3['restriction'] !== 'nacht') $fail('Einschränkung muss kleingeschrieben normalisiert werden.');

// Kombinierte Einschränkungen werden kanonisch normalisiert gespeichert
$row4 = $workflow->create('alice', '2026-11-29', 'Nacht, FRUEH', '', 'alice');
if ($row4['restriction'] !== 'frueh,nacht') $fail('Kombination muss kanonisch normalisiert werden (frueh,nacht), Ist: ' . $row4['restriction']);
$row5 = $workflow->create('alice', '2026-11-29', 'spaet,nacht', '', 'alice');
if ($row5['restriction'] !== 'spaet,nacht') $fail('spaet,nacht muss übernommen werden.');
try { $workflow->create('alice', '2026-11-29', 'frueh,quatsch', '', 'alice'); $fail('Kombination mit ungültigem Bestandteil muss abgelehnt werden.'); }
catch (InvalidArgumentException) {}

// Bulk
$created = $workflow->createBulk([['uid' => 'alice', 'day' => '2026-12-01'], ['uid' => 'bob', 'day' => '2026-12-01', 'restriction' => 'frueh', 'note' => 'x']], 'office1');
if (count($created) !== 2) $fail('Bulk muss alle Einträge anlegen.');
try { $workflow->createBulk([['uid' => 'alice', 'day' => '2026-12-01'], ['uid' => 'alice', 'day' => 'bad']], 'office1'); $fail('Bulk mit ungültigem Eintrag muss ablehnen.'); }
catch (InvalidArgumentException) {}

// Löschen: eigene, fremde ohne Büro, fremde mit Büro, fehlende
$workflow->delete($row2['id'], 'alice', false);
if ($store->get($row2['id']) !== null) $fail('Eigene Kapazität muss löschbar sein.');
try { $workflow->delete($row['id'], 'mallory', false); $fail('Fremde Kapazität ohne Büro-Recht darf nicht löschbar sein.'); }
catch (DomainException) {}
if ($store->get($row['id']) === null) $fail('Fremde Kapazität darf ohne Büro-Recht nicht gelöscht worden sein.');
$workflow->delete($row['id'], 'mallory', true);
if ($store->get($row['id']) !== null) $fail('Büro muss fremde Kapazität löschen dürfen.');
try { $workflow->delete(999999, 'alice', false); $fail('Fehlende Kapazität muss DomainException werfen.'); }
catch (DomainException) {}

echo "CapacityWorkflowTest: OK\n";
}
