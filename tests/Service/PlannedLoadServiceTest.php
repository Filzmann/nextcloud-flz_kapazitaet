<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IConfig::class)) { interface IConfig { public function getSystemValueString(string $key, string $default = ''); } }
}

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) { class Event { public function __construct() {} } }
    if (!interface_exists(IEventDispatcher::class)) { interface IEventDispatcher { public function dispatchTyped(object $event): void; } }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzKapazitaet\PublicApi\V1\PlannedLoadInterval;
    use OCA\FlzKapazitaet\PublicApi\V1\PlannedLoadQueryEvent;
    use OCA\FlzKapazitaet\Service\PlannedLoadService;

    /*
     * Invariante: Der planned-load-V1-Consumer summieriert die gemeldete geplante
     * Belastung pro UID, nennt die meldenden Quellen sortiert/eindeutig und ist
     * fail-closed (ungültige Eingabe, Dispatch-Fehler => 0). currentMonth liefert
     * den laufenden Kalendermonat in der Instanz-Zeitzone.
     */
    $fail = static function (string $message): void { throw new RuntimeException($message); };
    $assertSame = static function (mixed $expected, mixed $actual, string $message) use ($fail): void {
        if ($expected !== $actual) $fail($message . ' Erwartet: ' . var_export($expected, true) . '; erhalten: ' . var_export($actual, true));
    };

    $config = new class implements \OCP\IConfig {
        public function getSystemValueString(string $key, string $default = ''): string { return $key === 'timezone' ? 'Europe/Berlin' : $default; }
    };
    $dispatcher = static function (array $loads, bool $throw = false): \OCP\EventDispatcher\IEventDispatcher {
        return new class($loads, $throw) implements \OCP\EventDispatcher\IEventDispatcher {
            public function __construct(private array $loads, private bool $throw) {}
            public function dispatchTyped(object $event): void {
                if ($this->throw) throw new RuntimeException('kaputt');
                if ($event instanceof PlannedLoadQueryEvent) {
                    foreach ($this->loads as $load) $event->add($load);
                }
            }
        };
    };

    $start = new DateTimeImmutable('2026-11-01T00:00:00+00:00');
    $end = new DateTimeImmutable('2026-12-01T00:00:00+00:00');

    // Allow: Summe pro UID, Quellen sortiert/eindeutig, fremde UIDs ignoriert.
    $service = new PlannedLoadService($dispatcher([
        new PlannedLoadInterval('alice', 'flzplaner', new DateTimeImmutable('2026-11-10T08:00:00+00:00'), new DateTimeImmutable('2026-11-10T14:00:00+00:00'), 600),
        new PlannedLoadInterval('alice', 'flzurlaub', new DateTimeImmutable('2026-11-20T00:00:00+00:00'), new DateTimeImmutable('2026-11-21T00:00:00+00:00'), 800),
        new PlannedLoadInterval('alice', 'flzplaner', new DateTimeImmutable('2026-11-11T08:00:00+00:00'), new DateTimeImmutable('2026-11-11T12:00:00+00:00'), 400),
        new PlannedLoadInterval('bob', 'flzcalendar', new DateTimeImmutable('2026-11-12T10:00:00+00:00'), new DateTimeImmutable('2026-11-12T11:00:00+00:00'), 100),
    ]), $config);
    $load = $service->plannedLoadFor('alice', $start, $end);
    $assertSame(1800, $load['planned_hundredths'], 'Die geplanten Stunden müssen pro UID aufsummiert werden.');
    $assertSame(['flzplaner', 'flzurlaub'], $load['sources'], 'Quellen müssen sortiert und eindeutig sein.');
    $assertSame(100, $service->plannedLoadFor('bob', $start, $end)['planned_hundredths'], 'Anderer UID nur dessen Belastung.');
    $assertSame(0, $service->plannedLoadFor('nobody', $start, $end)['planned_hundredths'], 'Unbekannte UID muss 0 liefern.');

    // Fail-closed: ungültige Eingabe und Dispatch-Fehler.
    $assertSame(['planned_hundredths' => 0, 'sources' => []], $service->plannedLoadFor('', $start, $end), 'Leere UID muss fail-closed 0 liefern.');
    $assertSame(['planned_hundredths' => 0, 'sources' => []], $service->plannedLoadFor('alice', $end, $start), 'Ungültiger Zeitraum muss fail-closed 0 liefern.');
    $broken = new PlannedLoadService($dispatcher([], true), $config);
    $assertSame(['planned_hundredths' => 0, 'sources' => []], $broken->plannedLoadFor('alice', $start, $end), 'Dispatch-Fehler müssen fail-closed 0 liefern.');

    // currentMonth: laufender Monat in der Instanz-Zeitzone.
    [$mStart, $mEnd] = $service->currentMonth();
    $now = new DateTimeImmutable('now', new DateTimeZone('Europe/Berlin'));
    $assertSame($now->format('Y-m'), $mStart->format('Y-m'), 'currentMonth muss im laufenden Monat beginnen.');
    $assertSame('00:00:00', $mStart->format('H:i:s'), 'Monatsbeginn muss Mitternacht sein.');
    $assertSame($now->modify('first day of next month')->format('Y-m-d'), $mEnd->format('Y-m-d'), 'Monatsende muss der erste Tag des Folgemonats sein.');

    echo "PlannedLoadServiceTest: OK\n";
}
