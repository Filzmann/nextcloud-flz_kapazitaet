<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Tests\Support;

use OCA\FlzKapazitaet\Repository\CapacityStore;

final class InMemoryCapacityStore implements CapacityStore {
    /** @var array<int,array> */
    private array $rows = [];
    private int $nextId = 1;

    public function insert(array $capacity): array {
        $row = ['id' => $this->nextId++] + $capacity;
        $this->rows[$row['id']] = $row;
        return $row;
    }

    public function delete(int $id): void { unset($this->rows[$id]); }

    public function get(int $id): ?array { return $this->rows[$id] ?? null; }

    public function findExisting(string $assistantUid, string $day, string $restriction): ?array {
        foreach ($this->rows as $row) {
            $rowDay = $row['day'] instanceof \DateTimeInterface ? $row['day']->format('Y-m-d') : (string)$row['day'];
            if ((string)$row['assistant_uid'] === $assistantUid && $rowDay === $day && (string)$row['restriction'] === $restriction) return $row;
        }
        return null;
    }

    public function listForUids(array $uids, ?string $fromDay = null, ?string $toDay = null): array {
        return $this->filter(static fn(array $row): bool => in_array((string)$row['assistant_uid'], $uids, true), $fromDay, $toDay);
    }

    public function listAll(?string $fromDay = null, ?string $toDay = null): array {
        return $this->filter(static fn(): bool => true, $fromDay, $toDay);
    }

    public function deleteOlderThan(string $cutoffDay): int {
        $deleted = 0;
        foreach ($this->rows as $id => $row) {
            $day = $row['day'] instanceof \DateTimeInterface ? $row['day']->format('Y-m-d') : (string)$row['day'];
            if (strcmp($day, $cutoffDay) < 0) { unset($this->rows[$id]); $deleted++; }
        }
        return $deleted;
    }

    public function deleteForAssistant(string $assistantUid): int {
        $deleted = 0;
        foreach ($this->rows as $id => $row) {
            if ((string)$row['assistant_uid'] === $assistantUid) { unset($this->rows[$id]); $deleted++; }
        }
        return $deleted;
    }

    /** @return list<array> */
    private function filter(callable $uidMatch, ?string $fromDay, ?string $toDay): array {
        $rows = array_values(array_filter($this->rows, static function (array $row) use ($uidMatch, $fromDay, $toDay): bool {
            $day = $row['day'] instanceof \DateTimeInterface ? $row['day']->format('Y-m-d') : (string)$row['day'];
            if ($fromDay !== null && strcmp($day, $fromDay) < 0) return false;
            if ($toDay !== null && strcmp($day, $toDay) > 0) return false;
            return $uidMatch($row);
        }));
        $dayOf = static fn(array $row): string => $row['day'] instanceof \DateTimeInterface ? $row['day']->format('Y-m-d') : (string)$row['day'];
        usort($rows, static fn(array $a, array $b): int => [$dayOf($a), $a['id']] <=> [$dayOf($b), $b['id']]);
        return $rows;
    }
}
