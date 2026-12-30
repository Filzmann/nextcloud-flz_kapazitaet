<?php

declare(strict_types=1);

namespace OCP\EventDispatcher { if (!class_exists(Event::class)) { class Event { public function __construct() {} } } interface IEventListener { public function handle(Event $event): void; } }

namespace {

use OCA\FlzKapazitaet\PublicApi\V1\PlannedLoadInterval;
use OCA\FlzKapazitaet\PublicApi\V1\PlannedLoadQueryEvent;

$fail = static function (string $message): void { throw new RuntimeException($message); };

// Intervall-Vertrag: Validierung
try { new PlannedLoadInterval('', 'flzplaner', new DateTimeImmutable('2026-11-26T08:00:00+00:00'), new DateTimeImmutable('2026-11-26T14:00:00+00:00'), 600); $fail('Leere UID muss abgelehnt werden.'); }
catch (InvalidArgumentException) {}
try { new PlannedLoadInterval('alice', '', new DateTimeImmutable('2026-11-26T08:00:00+00:00'), new DateTimeImmutable('2026-11-26T14:00:00+00:00'), 600); $fail('Leere Quelle muss abgelehnt werden.'); }
catch (InvalidArgumentException) {}
try { new PlannedLoadInterval('alice', 'flzplaner', new DateTimeImmutable('2026-11-26T14:00:00+00:00'), new DateTimeImmutable('2026-11-26T08:00:00+00:00'), 600); $fail('Umgekehrter Zeitraum muss abgelehnt werden.'); }
catch (InvalidArgumentException) {}
try { new PlannedLoadInterval('alice', 'flzplaner', new DateTimeImmutable('2026-11-26T08:00:00+00:00'), new DateTimeImmutable('2026-11-26T14:00:00+00:00'), 0); $fail('Weder Stunden noch Tage gesetzt muss abgelehnt werden.'); }
catch (InvalidArgumentException) {}
try { new PlannedLoadInterval('alice', 'flzplaner', new DateTimeImmutable('2026-11-26T08:00:00+00:00'), new DateTimeImmutable('2026-11-26T14:00:00+00:00'), -100); $fail('Negative Stunden müssen abgelehnt werden.'); }
catch (InvalidArgumentException) {}
try { new PlannedLoadInterval('alice', 'flzurlaub', new DateTimeImmutable('2026-11-26T00:00:00+00:00'), new DateTimeImmutable('2026-11-27T00:00:00+00:00'), 0, 0); $fail('Nicht-positive Urlaubstage müssen abgelehnt werden.'); }
catch (InvalidArgumentException) {}
try { new PlannedLoadInterval('alice', 'flzurlaub', new DateTimeImmutable('2026-11-26T00:00:00+00:00'), new DateTimeImmutable('2026-11-27T00:00:00+00:00'), 0, -3); $fail('Negative Urlaubstage müssen abgelehnt werden.'); }
catch (InvalidArgumentException) {}

// Additiv: Urlaub als reine Tageszahl (hours 0, days gesetzt) ist gültig.
$daysOnly = new PlannedLoadInterval('alice', 'flzurlaub', new DateTimeImmutable('2026-11-26T00:00:00+00:00'), new DateTimeImmutable('2026-11-27T00:00:00+00:00'), 0, 1);
if ($daysOnly->days() !== 1 || $daysOnly->hoursHundredths() !== 0) $fail('Urlaubstage müssen über days() erreichbar sein.');

// Event-Vertrag: ungültiger Zeitraum, Filterung nach UID und Überlappung
try { new PlannedLoadQueryEvent(new DateTimeImmutable('2026-11-27'), new DateTimeImmutable('2026-11-27'), ['alice']); $fail('Gleicher Start/Ende muss abgelehnt werden.'); }
catch (InvalidArgumentException) {}

$event = new PlannedLoadQueryEvent(new DateTimeImmutable('2026-11-26T00:00:00+00:00'), new DateTimeImmutable('2026-11-28T00:00:00+00:00'), ['alice', 'alice', 'bob']);
if ($event->employeeUids() !== ['alice', 'bob']) $fail('UIDs müssen eindeutig und in Reihenfolge bleiben.');
$event->add(new PlannedLoadInterval('alice', 'flzplaner', new DateTimeImmutable('2026-11-26T08:00:00+00:00'), new DateTimeImmutable('2026-11-26T14:00:00+00:00'), 600));
$event->add(new PlannedLoadInterval('mallory', 'flzplaner', new DateTimeImmutable('2026-11-26T08:00:00+00:00'), new DateTimeImmutable('2026-11-26T14:00:00+00:00'), 600)); // nicht angefragt -> ignoriert
$event->add(new PlannedLoadInterval('alice', 'flzurlaub', new DateTimeImmutable('2026-12-24T00:00:00+00:00'), new DateTimeImmutable('2026-12-25T00:00:00+00:00'), 800)); // außerhalb des Fensters -> ignoriert
$event->add(new PlannedLoadInterval('bob', 'flzcalendar', new DateTimeImmutable('2026-11-27T10:00:00+00:00'), new DateTimeImmutable('2026-11-27T11:00:00+00:00'), 100));
if (count($event->loads()) !== 2) $fail('Event muss UID- und Zeitraumfilter anwenden.');
$first = $event->loads()[0]->toArray();
if ($first !== ['uid' => 'alice', 'source' => 'flzplaner', 'start' => '2026-11-26T08:00:00+00:00', 'end' => '2026-11-26T14:00:00+00:00', 'hours_hundredths' => 600, 'days' => null]) $fail('toArray-Vertrag verletzt: ' . json_encode($first));
if ($event->loads()[0]->contractVersion() !== '1.0') $fail('Vertragsversion muss 1.0 sein.');

echo "PlannedLoadContractTest: OK\n";
}
