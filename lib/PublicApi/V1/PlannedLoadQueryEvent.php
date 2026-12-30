<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\PublicApi\V1;

use DateTimeImmutable;
use InvalidArgumentException;
use OCP\EventDispatcher\Event;

/**
 * Zweck: Fragt die Quell-Apps (flzplaner, flzcalendar, flzurlaub) synchron nach
 * bereits geplanter Belastung (Dienste, Termine, Urlaub) eines Zeitraums, um die
 * DPA-Absicherung um die geplanten Stunden/Urlaube kürzen zu können.
 * Zusammenspiel: flz_kapazitaet dispatcht das Event; jeder installierte Provider
 * (Listener in der Quell-App) fügt ausschließlich passende PlannedLoadInterval-
 * Objekte hinzu. Vertrag: Ohne installierten Provider bleibt das Ergebnis leer —
 * ein gültiger Standalone-Zustand (keine geplante Belastung gemeldet).
 */
final class PlannedLoadQueryEvent extends Event {
    /** @var array<string,true> */
    private array $employees;
    /** @var list<PlannedLoadInterval> */
    private array $loads = [];

    /** @param list<string> $employeeUids */
    public function __construct(private DateTimeImmutable $start, private DateTimeImmutable $end, array $employeeUids) {
        parent::__construct();
        if ($start >= $end) throw new InvalidArgumentException('Ungültiger Abfragezeitraum.');
        $this->employees = array_fill_keys(array_values(array_unique(array_filter(array_map('strval', $employeeUids)))), true);
    }

    public function start(): DateTimeImmutable { return $this->start; }
    public function end(): DateTimeImmutable { return $this->end; }
    /** @return list<string> */
    public function employeeUids(): array { return array_keys($this->employees); }

    public function add(PlannedLoadInterval $load): void {
        if (!isset($this->employees[$load->employeeUid()]) || !$load->overlaps($this->start, $this->end)) return;
        $this->loads[] = $load;
    }

    /** @return list<PlannedLoadInterval> */
    public function loads(): array { return $this->loads; }
}
