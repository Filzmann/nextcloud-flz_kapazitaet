<?php

declare(strict_types=1);

namespace OCP\EventDispatcher { if (!class_exists(Event::class)) { class Event { public function __construct() {} } } interface IEventListener { public function handle(Event $event): void; } }

namespace {

use OCA\FlzKapazitaet\Listener\CapacityQueryListener;
use OCA\FlzKapazitaet\PublicApi\V1\CapacityInterval;
use OCA\FlzKapazitaet\PublicApi\V1\CapacityQueryEvent;
use OCA\FlzKapazitaet\Tests\Support\InMemoryCapacityStore;

$fail = static function (string $message): void { throw new RuntimeException($message); };

// Event-Vertrag: ungültiger Zeitraum, Filterung nach UID und Überlappung
try { new CapacityQueryEvent(new DateTimeImmutable('2026-11-27'), new DateTimeImmutable('2026-11-27'), ['alice']); $fail('Gleiches Start/Ende muss abgelehnt werden.'); }
catch (InvalidArgumentException) {}

$event = new CapacityQueryEvent(new DateTimeImmutable('2026-11-26T00:00:00+00:00'), new DateTimeImmutable('2026-11-28T00:00:00+00:00'), ['alice', 'alice', 'bob']);
if ($event->employeeUids() !== ['alice', 'bob']) $fail('UIDs müssen eindeutig und in Reihenfolge bleiben.');
$event->add(new CapacityInterval('alice', '2026-11-26'));
$event->add(new CapacityInterval('mallory', '2026-11-26')); // nicht angefragt -> ignoriert
$event->add(new CapacityInterval('alice', '2026-12-24')); // außerhalb des Fensters -> ignoriert
$event->add(new CapacityInterval('bob', '2026-11-27', 'nacht', 'Notiz'));
if (count($event->capacities()) !== 2) $fail('Event muss UID- und Zeitraumfilter anwenden.');
$first = $event->capacities()[0]->toArray();
if ($first !== ['uid' => 'alice', 'day' => '2026-11-26', 'restriction' => '', 'note' => null]) $fail('toArray-Vertrag verletzt: ' . json_encode($first));

// Intervall-Vertrag
try { new CapacityInterval('alice', '26.11.2026'); $fail('Ungültiger Tag muss abgelehnt werden.'); }
catch (InvalidArgumentException) {}
try { new CapacityInterval('alice', '2026-11-26', 'alles'); $fail('Ungültige Einschränkung muss abgelehnt werden.'); }
catch (InvalidArgumentException) {}
$interval = new CapacityInterval('alice', '2026-11-26', ' NACHT ');
if ($interval->restriction() !== 'nacht') $fail('Einschränkung muss normalisiert werden.');
// Kombinierte Einschränkung im V1-Vertrag (kommasepariert, ODER, kanonisch sortiert)
$combo = new CapacityInterval('alice', '2026-11-26', 'Nacht,frueh');
if ($combo->restriction() !== 'frueh,nacht') $fail('Kombination muss im V1-Vertrag kanonisch normalisiert werden, Ist: ' . $combo->restriction());
if ($combo->toArray()['restriction'] !== 'frueh,nacht') $fail('toArray muss die Kombination liefern.');
try { new CapacityInterval('alice', '2026-11-26', 'frueh,alles'); $fail('Ungültiger Bestandteil in Kombination muss abgelehnt werden.'); }
catch (InvalidArgumentException) {}
if (!$interval->overlaps(new DateTimeImmutable('2026-11-26T23:00:00+00:00'), new DateTimeImmutable('2026-11-27T01:00:00+00:00'))) $fail('Intervall muss Überlappung über Mitternacht erkennen.');
if ($interval->overlaps(new DateTimeImmutable('2026-11-27T00:00:00+00:00'), new DateTimeImmutable('2026-11-27T08:00:00+00:00'))) $fail('Intervall darf nicht über den Folgetag hinausreichen.');

// coversShift: Abgleichregel Tag + Einschränkung in Instanz-Zeitzone (Europe/Berlin = UTC+1 im Winter).
$tz = 'Europe/Berlin';
$allDay = new CapacityInterval('alice', '2026-11-26');
if (!$allDay->coversShift(new DateTimeImmutable('2026-11-26T08:00:00+01:00'), new DateTimeImmutable('2026-11-26T16:00:00+01:00'), $tz)) $fail('Leere Einschränkung muss jede Schicht des Tages decken.');
if ($allDay->coversShift(new DateTimeImmutable('2026-11-27T08:00:00+01:00'), new DateTimeImmutable('2026-11-27T16:00:00+01:00'), $tz)) $fail('Anderer Kalendertag darf nicht gedeckt sein.');
$frueh = new CapacityInterval('alice', '2026-11-26', 'frueh');
if (!$frueh->coversShift(new DateTimeImmutable('2026-11-26T06:00:00+01:00'), new DateTimeImmutable('2026-11-26T14:00:00+01:00'), $tz)) $fail('Frühschicht (Beginn vor 12 Uhr) muss frueh decken.');
if ($frueh->coversShift(new DateTimeImmutable('2026-11-26T14:00:00+01:00'), new DateTimeImmutable('2026-11-26T22:00:00+01:00'), $tz)) $fail('Spätschicht darf nicht von frueh gedeckt sein.');
$nacht = new CapacityInterval('alice', '2026-11-26', 'nacht');
if (!$nacht->coversShift(new DateTimeImmutable('2026-11-26T22:00:00+01:00'), new DateTimeImmutable('2026-11-27T06:00:00+01:00'), $tz)) $fail('Nachtschicht muss nacht decken.');
if ($nacht->coversShift(new DateTimeImmutable('2026-11-26T08:00:00+01:00'), new DateTimeImmutable('2026-11-26T16:00:00+01:00'), $tz)) $fail('Tagschicht darf nicht von nacht gedeckt sein.');
if ($allDay->coversShift(new DateTimeImmutable('2026-11-26T16:00:00+01:00'), new DateTimeImmutable('2026-11-26T15:00:00+01:00'), $tz)) $fail('Ungültiges Intervall (Ende vor Start) darf nichts decken.');

// Listener: beantwortet nur angefragte UIDs im Zeitraum aus dem Store
$store = new InMemoryCapacityStore();
$store->insert(['assistant_uid' => 'alice', 'day' => new DateTimeImmutable('2026-11-26'), 'restriction' => '', 'note' => null, 'created_by' => 'office1', 'created_at' => new DateTimeImmutable(), 'updated_at' => new DateTimeImmutable()]);
$store->insert(['assistant_uid' => 'alice', 'day' => new DateTimeImmutable('2026-12-24'), 'restriction' => 'nacht', 'note' => 'außerhalb', 'created_by' => 'office1', 'created_at' => new DateTimeImmutable(), 'updated_at' => new DateTimeImmutable()]);
$store->insert(['assistant_uid' => 'bob', 'day' => new DateTimeImmutable('2026-11-27'), 'restriction' => 'tag', 'note' => null, 'created_by' => 'office1', 'created_at' => new DateTimeImmutable(), 'updated_at' => new DateTimeImmutable()]);
$store->insert(['assistant_uid' => 'bob', 'day' => new DateTimeImmutable('2026-11-26'), 'restriction' => 'frueh,nacht', 'note' => 'kombi', 'created_by' => 'office1', 'created_at' => new DateTimeImmutable(), 'updated_at' => new DateTimeImmutable()]);
$store->insert(['assistant_uid' => 'mallory', 'day' => new DateTimeImmutable('2026-11-27'), 'restriction' => '', 'note' => null, 'created_by' => 'office1', 'created_at' => new DateTimeImmutable(), 'updated_at' => new DateTimeImmutable()]);
$listener = new CapacityQueryListener($store);
$event2 = new CapacityQueryEvent(new DateTimeImmutable('2026-11-26T00:00:00+00:00'), new DateTimeImmutable('2026-11-28T00:00:00+00:00'), ['alice', 'bob']);
$listener->handle($event2);
$days = array_map(static fn(CapacityInterval $c): array => $c->toArray(), $event2->capacities());
if (count($days) !== 3) $fail('Listener darf nur angefragte UIDs im Fenster liefern, got: ' . json_encode($days));
$comboRow = null; foreach ($days as $d) { if (($d['restriction'] ?? '') === 'frueh,nacht') $comboRow = $d; }
if ($comboRow === null) $fail('Listener muss Kombinations-Einschränkung unverändert ausliefern, got: ' . json_encode($days));
if ($days[0]['uid'] !== 'alice' || $days[0]['day'] !== '2026-11-26' || $days[2]['uid'] !== 'bob' || $days[2]['day'] !== '2026-11-27') $fail('Listener-Ergebnisreihenfolge/-inhalt falsch: ' . json_encode($days));
// Fremd-Event wird ignoriert
$listener->handle(new OCP\EventDispatcher\Event());

echo "CapacityQueryContractTest: OK\n";
}
