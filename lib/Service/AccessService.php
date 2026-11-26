<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Service;

use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\IUserSession;

/**
 * Deny by default: Lesen/Schreiben eigener Kapazitäten ist für die betroffene Person erlaubt;
 * Büros (native Nextcloud-Gruppen aus AppConfig `office_groups`, kommagetrennt) dürfen alle
 * Kapazitäten lesen und für beliebige Assistenzen anlegen/löschen.
 */
final class AccessService {
    public const APP_ID = 'flz_kapazitaet';

    public function __construct(private IUserSession $session, private IGroupManager $groups, private IAppConfig $config) {}

    public function currentUid(): string {
        $user = $this->session->getUser();
        if ($user === null) throw new \DomainException('Nicht angemeldet.');
        return (string)$user->getUID();
    }

    /** @return list<string> */
    public function officeGroups(): array {
        $raw = $this->config->getValueString(self::APP_ID, 'office_groups', '');
        return array_values(array_unique(array_filter(array_map('trim', explode(',', $raw)), static fn(string $g): bool => $g !== '')));
    }

    public function isOffice(): bool {
        $user = $this->session->getUser();
        if ($user === null) return false;
        $groups = $this->officeGroups();
        if ($groups === []) return false;
        return count(array_intersect($this->groups->getUserGroupIds($user), $groups)) > 0;
    }

    public function isAdmin(): bool {
        $user = $this->session->getUser();
        return $user !== null && in_array('admin', $this->groups->getUserGroupIds($user), true);
    }

    /** @return list<string> normalisierte, existierende Gruppen-IDs; leer löscht die Konfiguration */
    public function saveOfficeGroups(string $csv): array {
        $groups = array_values(array_unique(array_filter(array_map('trim', explode(',', $csv)), static fn(string $g): bool => $g !== '')));
        foreach ($groups as $group) {
            if (!$this->groups->groupExists($group)) throw new \InvalidArgumentException('Unbekannte Nextcloud-Gruppe: ' . $group);
        }
        $this->config->setValueString(self::APP_ID, 'office_groups', implode(',', $groups));
        return $groups;
    }

    public function canWrite(string $assistantUid): bool {
        return $this->isOffice() || $this->currentUid() === $assistantUid;
    }

    public function assertCanWrite(string $assistantUid): void {
        if (!$this->canWrite($assistantUid)) throw new \DomainException('Keine Berechtigung für Kapazitäten dieser Assistenz.');
    }
}
