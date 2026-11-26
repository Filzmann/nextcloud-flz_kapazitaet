<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\PublicApi\V1;

use DateTimeImmutable;
use InvalidArgumentException;
use OCP\EventDispatcher\Event;

/**
 * Zweck: Fragt aktivierte Provider synchron nach Kapazitätsmeldungen eines sichtbaren Zeitraums.
 * Zusammenspiel: Konsumenten (z. B. flz_akut) dispatchen das Event; der Provider
 * (flz_kapazitaet) fügt ausschließlich passende CapacityInterval-Objekte hinzu.
 * Vertrag: Ohne installierten Provider (class_exists schlägt fehl) bleibt das Ergebnis leer —
 * ein gültiger Standalone-Zustand.
 */
final class CapacityQueryEvent extends Event {
    /** @var array<string,true> */
    private array $employees;
    /** @var list<CapacityInterval> */
    private array $capacities = [];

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

    public function add(CapacityInterval $capacity): void {
        if (!isset($this->employees[$capacity->employeeUid()]) || !$capacity->overlaps($this->start, $this->end)) return;
        $this->capacities[] = $capacity;
    }

    /** @return list<CapacityInterval> */
    public function capacities(): array { return $this->capacities; }
}
