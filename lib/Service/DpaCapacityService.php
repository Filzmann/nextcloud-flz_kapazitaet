<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Service;

use OCP\App\IAppManager;
use OCP\IServerContainer;

/**
 * Konsumiert den öffentlichen V1-Vertrag „dpa-case-capacity“ der App flz_dpa
 * (DPA-Fallsteuerung): Kapazitätsdatensätze D-markierter Fälle mit Absicherung.
 * Fail-closed: ohne aktivierte App, ohne ladbare Vertragsklassen, bei nicht
 * unterstützter Version, bei Fehlern oder unsauberem Payload bleibt das Ergebnis
 * leer — ein gültiger Standalone-Zustand, keine Rechte, keine Fallback-Daten.
 * Es werden nur die eigenen Datensätze (employee_uid der angemeldeten Person)
 * geliefert; die serverseitige Autorisierung liegt in flz_dpa und hier im AccessService.
 */
final class DpaCapacityService {
    private const PROVIDER_CLASS = 'OCA\\FlzDpa\\PublicApi\\V1\\DpaCapacityProvider';
    private const CONTRACT_CLASS = 'OCA\\FlzDpa\\PublicApi\\V1\\Contract';
    private const DPA_APP_ID = 'flz_dpa';

    public function __construct(
        private IAppManager $appManager,
        private IServerContainer $container,
        private PlannedLoadService $plannedLoad,
        private string $providerClass = self::PROVIDER_CLASS,
        private string $contractClass = self::CONTRACT_CLASS,
    ) {}

    /**
     * @return list<array{case_id:int,employee_group:string,status:string,security:array{type:string,hours_hundredths:?int,gross_cents:?int,capacity_hundredths:int,vacation_day_hundredths:?int},capacity_hundredths:int,vacation_day_hundredths:?int}>
     */
    public function recordsForUid(string $uid): array {
        if (trim($uid) === '' || !$this->appManager->isEnabledForUser(self::DPA_APP_ID)) return [];
        if (!class_exists($this->contractClass) || !class_exists($this->providerClass)) return [];
        $contract = $this->contractClass;
        if (!is_callable([$contract, 'supports']) || !$contract::supports('1.0')) return [];
        try {
            $provider = $this->container->get($this->providerClass);
            $payload = $provider->capacityRecords();
        } catch (\Throwable) {
            return [];
        }
        if (!is_array($payload) || ($payload['contract'] ?? null) !== 'dpa-case-capacity' || !is_array($payload['cases'] ?? null)) return [];
        $records = [];
        foreach ($payload['cases'] as $case) {
            if (!is_array($case)
                || !isset($case['case_id'], $case['employee_uid'], $case['employee_group'], $case['status'], $case['security'], $case['capacity_hundredths'])
                || !is_int($case['case_id']) || !is_string($case['employee_uid']) || !is_array($case['security']) || !is_int($case['capacity_hundredths'])
                || $case['employee_uid'] !== $uid) {
                continue;
            }
            $records[] = [
                'case_id' => $case['case_id'],
                'employee_group' => (string)$case['employee_group'],
                'status' => (string)$case['status'],
                'security' => $case['security'],
                'capacity_hundredths' => $case['capacity_hundredths'],
                'vacation_day_hundredths' => $this->validDayValue($case['security']['vacation_day_hundredths'] ?? null),
            ];
        }
        return $records;
    }

    /**
     * Hervorhebungsdaten für die eigene Ansicht; null ohne D-Fälle.
     * Additiv: geplante_hundredths (bereits geplante Stunden im laufenden
     * Kalendermonat über den planned-load-V1-Vertrag, fail-closed 0) zuzüglich
     * der Urlaubstage × Urlaubstagswert; remaining_hundredths (Absicherung
     * abzüglich geplant, darf negativ sein).
     *
     * Urlaubstagswert: erster gesetzter Fall-Override (vacation_day_hundredths),
     * sonst Default Absicherung ÷ 30 (gerundet, mindestens 1 Hundertstel).
     *
     * @return array{cases:list<array{case_id:int,employee_group:string,status:string,security:array,capacity_hundredths:int,vacation_day_hundredths:?int}>,capacity_hundredths_total:int,planned_hundredths:int,vacation_day_hundredths:int,planned_sources:list<string>,remaining_hundredths:int,period:array{start:string,end:string}}|null
     */
    public function highlightForUid(string $uid): ?array {
        $records = $this->recordsForUid($uid);
        if ($records === []) return null;
        [$start, $end] = $this->plannedLoad->currentMonth();
        $load = $this->plannedLoad->plannedLoadFor($uid, $start, $end);
        $total = array_sum(array_map(static fn(array $r): int => $r['capacity_hundredths'], $records));
        $dayValue = $this->vacationDayValue($records, $total);
        $planned = $load['planned_hundredths'] + $load['vacation_days'] * $dayValue;
        return [
            'cases' => $records,
            'capacity_hundredths_total' => $total,
            'planned_hundredths' => $planned,
            'vacation_day_hundredths' => $dayValue,
            'planned_sources' => $load['sources'],
            'remaining_hundredths' => $total - $planned,
            'period' => ['start' => $start->format(DATE_ATOM), 'end' => $end->format(DATE_ATOM)],
        ];
    }

    /** Erster gesetzter Fall-Override, sonst Default: Absicherung ÷ 30, gerundet, ≥ 1. */
    private function vacationDayValue(array $records, int $total): int {
        foreach ($records as $record) {
            if ($record['vacation_day_hundredths'] !== null) {
                return $record['vacation_day_hundredths'];
            }
        }
        return max(1, (int)round($total / 30));
    }

    /** @param mixed $value */
    private function validDayValue($value): ?int {
        return is_int($value) && $value >= 1 ? $value : null;
    }
}
