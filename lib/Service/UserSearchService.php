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

    /** @return array{users: list<array{uid:string,name:string}>, truncated: bool} */
    public function search(string $query): array {
        $q = trim($query);
        if ($q === '') return ['users' => [], 'truncated' => false];
        $currentUid = $this->access->currentUid();
        if (!$this->access->isOffice()) {
            $user = $this->users->get($currentUid);
            if ($user === null) return ['users' => [], 'truncated' => false];
            $haystack = strtolower($currentUid . ' ' . $user->getDisplayName());
            return str_contains($haystack, strtolower($q))
                ? ['users' => [['uid' => $currentUid, 'name' => $user->getDisplayName()]], 'truncated' => false]
                : ['users' => [], 'truncated' => false];
        }
        // LIMIT+1 holen, um Truncation sicher zu erkennen
        $found = $this->users->search($q, self::LIMIT + 1);
        $out = [];
        foreach (array_slice($found, 0, self::LIMIT) as $user) {
            $out[] = ['uid' => (string)$user->getUID(), 'name' => (string)$user->getDisplayName()];
        }
        return ['users' => $out, 'truncated' => count($found) > self::LIMIT];
    }
}
