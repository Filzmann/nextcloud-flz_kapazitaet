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
        private string $providerClass = self::PROVIDER_CLASS,
        private string $contractClass = self::CONTRACT_CLASS,
    ) {}

    /**
     * @return list<array{case_id:int,employee_group:string,status:string,security:array{type:string,hours_hundredths:?int,gross_cents:?int,capacity_hundredths:int},capacity_hundredths:int}>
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
            ];
        }
        return $records;
    }

    /**
     * Hervorhebungsdaten für die eigene Ansicht; null ohne D-Fälle.
     *
     * @return array{cases:list<array{case_id:int,employee_group:string,status:string,security:array,capacity_hundredths:int}>,capacity_hundredths_total:int}|null
     */
    public function highlightForUid(string $uid): ?array {
        $records = $this->recordsForUid($uid);
        if ($records === []) return null;
        return [
            'cases' => $records,
            'capacity_hundredths_total' => array_sum(array_map(static fn(array $r): int => $r['capacity_hundredths'], $records)),
        ];
    }
}
