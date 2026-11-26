<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Repository;

interface CapacityStore {
    public function insert(array $capacity): array;
    public function delete(int $id): void;
    public function get(int $id): ?array;
    /** @param list<string> $uids @return list<array> */
    public function listForUids(array $uids, ?string $fromDay = null, ?string $toDay = null): array;
    /** @return list<array> */
    public function listAll(?string $fromDay = null, ?string $toDay = null): array;
    /** Löscht alle Kapazitäten mit day < $cutoffDay (Y-m-d). @return int Anzahl gelöschter Zeilen */
    public function deleteOlderThan(string $cutoffDay): int;
}
