<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Privacy;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

final class NextcloudKapazitaetPrivacySource implements KapazitaetPrivacySource {
    public function __construct(private IDBConnection $db) {}

    public function forSubject(string $uid, int $limit): array {
        $qb = $this->db->getQueryBuilder();
        $p = $qb->createNamedParameter($uid);
        $rows = $qb->select('id', 'assistant_uid', 'day', 'restriction', 'note', 'created_by', 'created_at')
            ->from('flz_kapazitaet_cap')
            ->where($qb->expr()->orX($qb->expr()->eq('assistant_uid', $p), $qb->expr()->eq('created_by', $p)))
            ->setMaxResults($limit)
            ->executeQuery()->fetchAllAssociative();
        foreach ($rows as &$row) {
            $row['id'] = (int)$row['id'];
            if ($row['day'] instanceof \DateTimeInterface) $row['day'] = $row['day']->format('Y-m-d');
        }
        return $rows;
    }
}
