<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Repository;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

final class DbCapacityStore implements CapacityStore {
    public function __construct(private IDBConnection $db) {}

    public function insert(array $capacity): array {
        $qb = $this->db->getQueryBuilder();
        $values = [];
        foreach ($capacity as $key => $value) $values[$key] = $qb->createNamedParameter($value, match (true) { $key === 'id' => IQueryBuilder::PARAM_INT, in_array($key, ['day', 'created_at', 'updated_at'], true) => IQueryBuilder::PARAM_DATE_IMMUTABLE, default => null });
        try {
            $qb->insert('flz_kapazitaet_cap')->values($values)->executeStatement();
        } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
            // Unique-Index (assistant_uid, day, restriction): Race zwischen findExisting und insert -> fachlicher 400 statt 503
            throw new \InvalidArgumentException('Es existiert bereits eine Kapazität für diese Assistenz an diesem Tag mit dieser Einschränkung.', 0, $e);
        }
        // Rückgabe normalisieren (day/created_at/updated_at als String), damit die Response serialisierbar ist
        return $this->normalize(['id' => (int)$this->db->lastInsertId('flz_kapazitaet_cap')] + $capacity);
    }

    public function delete(int $id): void {
        $qb = $this->db->getQueryBuilder();
        $qb->delete('flz_kapazitaet_cap')->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))->executeStatement();
    }

    public function get(int $id): ?array {
        $qb = $this->db->getQueryBuilder();
        $row = $qb->select('*')->from('flz_kapazitaet_cap')->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))->executeQuery()->fetchAssociative();
        return $row === false ? null : $this->normalize($row);
    }

    public function findExisting(string $assistantUid, string $day, string $restriction): ?array {
        $qb = $this->db->getQueryBuilder();
        $row = $qb->select('*')->from('flz_kapazitaet_cap')
            ->where($qb->expr()->eq('assistant_uid', $qb->createNamedParameter($assistantUid)))
            ->andWhere($qb->expr()->eq('day', $qb->createNamedParameter(new \DateTimeImmutable($day), IQueryBuilder::PARAM_DATE_IMMUTABLE)))
            ->andWhere($qb->expr()->eq('restriction', $qb->createNamedParameter($restriction)))
            ->setMaxResults(1)
            ->executeQuery()->fetchAssociative();
        return $row === false ? null : $this->normalize($row);
    }

    public function listForUids(array $uids, ?string $fromDay = null, ?string $toDay = null): array {
        if ($uids === []) return [];
        return $this->listWhere(null, fn($qb) => $qb->expr()->in('assistant_uid', $qb->createNamedParameter(array_values($uids), IQueryBuilder::PARAM_STR_ARRAY)), $fromDay, $toDay);
    }

    public function listAll(?string $fromDay = null, ?string $toDay = null): array {
        return $this->listWhere(null, null, $fromDay, $toDay);
    }

    public function deleteOlderThan(string $cutoffDay): int {
        $qb = $this->db->getQueryBuilder();
        return $qb->delete('flz_kapazitaet_cap')
            ->where($qb->expr()->lt('day', $qb->createNamedParameter(new \DateTimeImmutable($cutoffDay), IQueryBuilder::PARAM_DATE_IMMUTABLE)))
            ->executeStatement();
    }

    public function deleteForAssistant(string $assistantUid): int {
        $qb = $this->db->getQueryBuilder();
        return $qb->delete('flz_kapazitaet_cap')
            ->where($qb->expr()->eq('assistant_uid', $qb->createNamedParameter($assistantUid)))
            ->executeStatement();
    }

    private function listWhere(mixed $unused, ?\Closure $uidFilter, ?string $fromDay, ?string $toDay): array {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')->from('flz_kapazitaet_cap');
        if ($uidFilter !== null) $qb->andWhere($uidFilter($qb));
        if ($fromDay !== null) $qb->andWhere($qb->expr()->gte('day', $qb->createNamedParameter(new \DateTimeImmutable($fromDay), IQueryBuilder::PARAM_DATE_IMMUTABLE)));
        if ($toDay !== null) $qb->andWhere($qb->expr()->lte('day', $qb->createNamedParameter(new \DateTimeImmutable($toDay), IQueryBuilder::PARAM_DATE_IMMUTABLE)));
        $rows = $qb->orderBy('day', 'ASC')->addOrderBy('id', 'ASC')->executeQuery()->fetchAllAssociative();
        return array_map(fn(array $row): array => $this->normalize($row), $rows);
    }

    private function normalize(array $row): array {
        $row['id'] = (int)$row['id'];
        if ($row['day'] instanceof \DateTimeInterface) $row['day'] = $row['day']->format('Y-m-d');
        foreach (['created_at', 'updated_at'] as $key) if ($row[$key] instanceof \DateTimeInterface) $row[$key] = $row[$key]->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM);
        return $row;
    }
}
