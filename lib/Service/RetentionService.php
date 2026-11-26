<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Service;

use OCA\FlzKapazitaet\Repository\CapacityStore;
use OCP\IConfig;

/**
 * Fachliche Retention: Eine Kapazität wird gelöscht, sobald ihr Kalendertag
 * (Instanz-Zeitzone) plus die konfigurierte Frist (Default 30 Tage) in der
 * Vergangenheit liegt — Löschung erst NACH Ablauf des Kapazitätstags.
 */
final class RetentionService {
    public function __construct(private RetentionSettingsService $settings, private CapacityStore $store, private IConfig $systemConfig) {}

    public function timezone(): string {
        $tz = $this->systemConfig->getSystemValueString('timezone', 'UTC');
        return $tz === '' ? 'UTC' : $tz;
    }

    /** @return string Y-m-d-Stichtag in der Instanz-Zeitzone */
    public function cutoffDay(\DateTimeImmutable $now): string {
        $today = $now->setTimezone(new \DateTimeZone($this->timezone()));
        return $today->modify('-' . $this->settings->days() . ' days')->format('Y-m-d');
    }

    /** Löscht alle Kapazitäten mit day < cutoffDay. @return int Anzahl gelöschter Zeilen */
    public function deleteExpired(\DateTimeImmutable $now): int {
        return $this->store->deleteOlderThan($this->cutoffDay($now));
    }
}
