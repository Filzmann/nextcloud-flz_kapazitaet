<?php

declare(strict_types=1);

namespace OCP\EventDispatcher { if (!class_exists(Event::class)) { class Event { public function __construct() {} } } }

namespace {

use OCA\FlzKapazitaet\PublicApi\V1\AssistantContext;
use OCA\FlzKapazitaet\PublicApi\V1\AssistantContextQueryEvent;

$fail = static function (string $message): void { throw new RuntimeException($message); };

// Event-Vertrag: UIDs eindeutig, add() nur für angefragte UIDs, letzter Kontext gewinnt
$event = new AssistantContextQueryEvent(['alice', 'alice', 'bob']);
if ($event->employeeUids() !== ['alice', 'bob']) $fail('UIDs müssen eindeutig bleiben.');
$event->add(new AssistantContext('mallory', dpa: true)); // nicht angefragt -> ignoriert
$event->add(new AssistantContext('alice', entryDate: '2026-10-01'));
$event->add(new AssistantContext('alice', entryDate: '2026-11-05', dpa: true, team: 'West')); // ersetzt
$event->add(new AssistantContext('bob', team: 'East'));
$contexts = $event->contexts();
if (count($contexts) !== 2) $fail('Kontexte nur für angefragte UIDs, got: ' . json_encode(array_keys($contexts)));
if ($contexts['alice']->toArray() !== ['entryDate' => '2026-11-05', 'dpa' => true, 'team' => 'West']) $fail('toArray-Vertrag verletzt: ' . json_encode($contexts['alice']->toArray()));
if ($contexts['bob']->toArray() !== ['entryDate' => null, 'dpa' => false, 'team' => 'East']) $fail('toArray-Vertrag verletzt: ' . json_encode($contexts['bob']->toArray()));

// Ungültiges Eintrittsdatum wird abgelehnt
try { new AssistantContext('alice', entryDate: '01.10.2026'); $fail('Ungültiges Datumsformat muss abgelehnt werden.'); }
catch (InvalidArgumentException) {}

echo "AssistantContextContractTest: OK\n";
}
