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
    public const KEY_OFFICE_DELETE_GROUPS = 'office_delete_groups';
    /** Sentinel für „nicht konfiguriert“: Dann erbt office_delete_groups die office_groups. */
    private const UNSET = "\0unset";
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

    /**
     * Gruppen, die fremde Kapazitäten löschen dürfen. Ohne gespeicherte Konfiguration
     * erbt der Schlüssel die Büro-Gruppen; ein explizit geleerter Wert schaltet das
     * Fremd-Löschen ab (Eigene Kapazitäten darf jede Person selbst löschen).
     *
     * @return list<string>
     */
    public function officeDeleteGroups(): array {
        $raw = $this->config->getValueString(self::APP_ID, self::KEY_OFFICE_DELETE_GROUPS, self::UNSET);
        return self::normalize($raw === self::UNSET ? implode(',', $this->officeGroups()) : $raw);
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

    public function isOfficeDeleteFor(\OCP\IUser $user): bool
    {
        $groups = $this->officeDeleteGroups();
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

    /** @return list<string> normalisierte, existierende Gruppen-IDs; leer löscht die Konfiguration */
    public function saveOfficeDeleteGroups(string $csv): array {
        $groups = self::normalize($csv);
        foreach ($groups as $index => $group) {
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
        $this->config->setValueString(self::APP_ID, self::KEY_OFFICE_DELETE_GROUPS, implode(',', $groups));
        return $groups;
    }

    public function canWrite(string $assistantUid): bool {
        return $this->isOffice() || $this->currentUid() === $assistantUid;
    }

    public function assertCanWrite(string $assistantUid): void {
        if (!$this->canWrite($assistantUid)) throw new \DomainException('Keine Berechtigung für Kapazitäten dieser Assistenz.');
    }

    /** Löschen ist eine eigene Berechtigung: eigene Kapazitäten immer, fremde nur über die Lösch-Bürogruppen. */
    public function canDelete(string $assistantUid): bool {
        $user = $this->session->getUser();
        if ($user === null) return false;
        return $this->isOfficeDeleteFor($user) || $user->getUID() === $assistantUid;
    }

    public function assertCanDelete(string $assistantUid): void {
        if (!$this->canDelete($assistantUid)) throw new \DomainException('Keine Berechtigung zum Löschen von Kapazitäten dieser Assistenz.');
    }

    /** Berechtigungsmatrix (right-change): App-lokale Bürogruppen-Zeile schreibbar machen. */
    private const MATRIX_KEY_FOR_PERMISSION = [
        'capacity.read-all' => self::KEY_OFFICE_GROUPS,
        'capacity.manage-all.write' => self::KEY_OFFICE_GROUPS,
        'users.search-all' => self::KEY_OFFICE_GROUPS,
        'capacity.manage-all.delete' => self::KEY_OFFICE_DELETE_GROUPS,
    ];

    /**
     * Schreibzugriff der Berechtigungsmatrix (right-change): trägt die Gruppe in die native
     * Bürogruppen-Liste des Rechts ein bzw. aus. Die DPO-Prüfung liegt serverseitig in der Matrix.
     *
     * @return array{before:list<string>,after:list<string>}
     */
    public function setGroupAssigned(string $permission, string $group, bool $grant): array {
        $key = self::MATRIX_KEY_FOR_PERMISSION[$permission] ?? null;
        if ($key === null) throw new \InvalidArgumentException('Unbekanntes Kapazitäts-Recht.');
        if (!$this->groups->groupExists($group)) throw new \InvalidArgumentException('Unbekannte Nextcloud-Gruppe: ' . $group);
        $current = $key === self::KEY_OFFICE_DELETE_GROUPS ? $this->officeDeleteGroups() : $this->officeGroups();
        $before = $current;
        $set = array_fill_keys($current, true);
        if ($grant) {
            $set[$group] = true;
        } else {
            unset($set[$group]);
        }
        $after = array_values(array_keys($set));
        $this->config->setValueString(self::APP_ID, $key, implode(',', $after));
        return ['before' => $before, 'after' => $after];
    }
}
