<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Service;

use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\IUserSession;

/**
 * Retention der Kapazitätsmeldungen: Löschung X Tage nach Ablauf des Kapazitätstags.
 * Default 180 Tage (vereinheitlicht 2026-12-19), konfigurierbar 1–365 Tage — ausschließlich durch die native
 * Nextcloud-Gruppe „Datenschutzbeauftragte“ (serverseitig geprüft).
 */
final class RetentionSettingsService {
    public const APP_ID = 'flz_kapazitaet';
    public const KEY = 'retention_days';
    public const DEFAULT_DAYS = 180;
    public const MIN_DAYS = 1;
    public const MAX_DAYS = 365;
    public const DPO_GROUP = 'Datenschutzbeauftragte';

    public function __construct(private IAppConfig $config, private IGroupManager $groups, private IUserSession $session) {}

    public function days(): int {
        $days = $this->config->getValueInt(self::APP_ID, self::KEY, self::DEFAULT_DAYS);
        return max(self::MIN_DAYS, min(self::MAX_DAYS, $days));
    }

    public function save(int $days): int {
        $this->assertDpo();
        if ($days < self::MIN_DAYS || $days > self::MAX_DAYS) {
            throw new \InvalidArgumentException('Die Aufbewahrung muss zwischen ' . self::MIN_DAYS . ' und ' . self::MAX_DAYS . ' Tagen liegen.');
        }
        $this->config->setValueInt(self::APP_ID, self::KEY, $days);
        return $days;
    }

    public function isDpo(): bool {
        $user = $this->session->getUser();
        return $user !== null && in_array(self::DPO_GROUP, $this->groups->getUserGroupIds($user), true);
    }

    private function assertDpo(): void {
        if (!$this->isDpo()) throw new \DomainException('Nur Datenschutzbeauftragte dürfen die Aufbewahrung konfigurieren.');
    }
}
