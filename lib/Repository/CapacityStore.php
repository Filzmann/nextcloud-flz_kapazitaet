<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Repository;

interface CapacityStore {
    public function insert(array $capacity): array;
    public function delete(int $id): void;
    public function get(int $id): ?array;
    /** Liefert die Kapazität mit exakt gleichem Dubletten-Schlüssel (UID, Tag als Y-m-d, Einschränkung) oder null. */
    public function findExisting(string $assistantUid, string $day, string $restriction): ?array;
    /** @param list<string> $uids @return list<array> */
    public function listForUids(array $uids, ?string $fromDay = null, ?string $toDay = null): array;
    /** @return list<array> */
    public function listAll(?string $fromDay = null, ?string $toDay = null): array;
    /** Löscht alle Kapazitäten mit day < $cutoffDay (Y-m-d). @return int Anzahl gelöschter Zeilen */
    public function deleteOlderThan(string $cutoffDay): int;
    /** Löscht alle Kapazitäten einer Assistenz (z. B. Demo-Cleanup). @return int Anzahl gelöschter Zeilen */
    public function deleteForAssistant(string $assistantUid): int;
}
