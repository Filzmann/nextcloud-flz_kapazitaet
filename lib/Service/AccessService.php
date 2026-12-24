<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Service;

use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\IUserSession;

/**
 * Deny by default: Lesen/Schreiben eigener Kapazitäten ist für die betroffene Person erlaubt;
 * Büros (native Nextcloud-Gruppen aus AppConfig `office_groups`, kommagetrennt) dürfen alle
 * Kapazitäten lesen und für beliebige Assistenzen anlegen/löschen. Default ohne Konfiguration:
 * DEFAULT_OFFICE_GROUPS; ein explizit geleerter Wert (admin-seitig gespeichert) schaltet
 * Büro-Rechte ab (deny by default bleibt erhalten).
 */
final class AccessService {
    public const APP_ID = 'flz_kapazitaet';
    public const KEY_OFFICE_GROUPS = 'office_groups';
    /**
     * Default ohne gespeicherte Konfiguration, orientiert an der Organisationsdefinition
     * (flz_organization): Rolle „office“ = Gruppe `Buero`, Rolle „eb“ = Gruppe `EB`.
     * Admin-seitig über `office_groups` überschreibbar; explizites Leeren schaltet Büro-Rechte ab.
     */
    public const DEFAULT_OFFICE_GROUPS = 'Buero,EB';

    public function __construct(private IUserSession $session, private IGroupManager $groups, private IAppConfig $config) {}

    public function currentUid(): string {
        $user = $this->session->getUser();
        if ($user === null) throw new \DomainException('Nicht angemeldet.');
        return (string)$user->getUID();
    }

    /** @return list<string> */
    public function officeGroups(): array {
        $raw = $this->config->getValueString(self::APP_ID, self::KEY_OFFICE_GROUPS, self::DEFAULT_OFFICE_GROUPS);
        return self::normalize($raw);
    }

    /** @return list<string> */
    public function defaultOfficeGroups(): array {
        return self::normalize(self::DEFAULT_OFFICE_GROUPS);
    }

    /** @return list<string> */
    private static function normalize(string $csv): array {
        return array_values(array_unique(array_filter(array_map('trim', explode(',', $csv)), static fn(string $g): bool => $g !== '')));
    }

    public function isOffice(): bool
    {
        $user = $this->session->getUser();
        return $user !== null && $this->isOfficeFor($user);
    }

    public function isOfficeFor(\OCP\IUser $user): bool
    {
        $groups = $this->officeGroups();
        if ($groups === []) return false;
        return count(array_intersect($this->groups->getUserGroupIds($user), $groups)) > 0;
    }

    public function isAdmin(): bool {
        $user = $this->session->getUser();
        return $user !== null && in_array('admin', $this->groups->getUserGroupIds($user), true);
    }

    /** @return list<string> normalisierte, existierende Gruppen-IDs; leer löscht die Konfiguration (Default greift nicht mehr) */
    public function saveOfficeGroups(string $csv): array {
        $groups = self::normalize($csv);
        foreach ($groups as $index => $group) {
            // Neuanlage-Vorschlag "new:<name>": erst beim expliziten Speichern anlegen.
            if (str_starts_with($group, 'new:')) {
                $name = substr($group, 4);
                if ($name === '' || !$this->groups->groupExists($name)) {
                    if ($name !== '') { $this->groups->createGroup($name); }
                }
                $groups[$index] = $name;
            }
        }
        foreach ($groups as $group) {
            if ($group === '' || !$this->groups->groupExists($group)) throw new \InvalidArgumentException('Unbekannte Nextcloud-Gruppe: ' . $group);
        }
        $this->config->setValueString(self::APP_ID, self::KEY_OFFICE_GROUPS, implode(',', $groups));
        return $groups;
    }

    public function canWrite(string $assistantUid): bool {
        return $this->isOffice() || $this->currentUid() === $assistantUid;
    }

    public function assertCanWrite(string $assistantUid): void {
        if (!$this->canWrite($assistantUid)) throw new \DomainException('Keine Berechtigung für Kapazitäten dieser Assistenz.');
    }
}
