<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Service;

use OCP\IUserManager;

/**
 * Komfortsuche nach Assistenz-UID/Anzeigename für die Erfassungsmaske.
 * Deny by default: Nur Büros (native Gruppen aus office_groups) dürfen beliebige
 * Nutzer suchen; alle anderen erhalten ausschließlich den eigenen Datensatz.
 */
final class UserSearchService {
    private const LIMIT = 20;

    public function __construct(private AccessService $access, private IUserManager $users) {}

    /** @return list<array{uid:string,name:string}> */
    public function search(string $query): array {
        $q = trim($query);
        if ($q === '') return [];
        $currentUid = $this->access->currentUid();
        if (!$this->access->isOffice()) {
            $user = $this->users->get($currentUid);
            if ($user === null) return [];
            $haystack = strtolower($currentUid . ' ' . $user->getDisplayName());
            return str_contains($haystack, strtolower($q))
                ? [['uid' => $currentUid, 'name' => $user->getDisplayName()]]
                : [];
        }
        $out = [];
        foreach ($this->users->search($q, self::LIMIT) as $user) {
            $out[] = ['uid' => (string)$user->getUID(), 'name' => (string)$user->getDisplayName()];
        }
        return array_slice($out, 0, self::LIMIT);
    }
}
