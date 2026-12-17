<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Domain;

use OCA\FlzKapazitaet\Repository\CapacityStore;

final class CapacityWorkflow {
    public function __construct(private CapacityStore $store) {}

    public function validateDay(string $day): string {
        $day = trim($day);
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $day);
        if ($dt === false || $dt->format('Y-m-d') !== $day) throw new \InvalidArgumentException('Der Tag muss als JJJJ-MM-TT angegeben werden.');
        return $day;
    }

    public function validateRestriction(string $restriction): string {
        $normalized = CapacityMatching::normalizeRestriction($restriction);
        if ($normalized === null) throw new \InvalidArgumentException('Die Einschränkung muss leer oder eine Kombination aus früh, spät, Tag und Nacht sein.');
        return $normalized;
    }

    public function create(string $assistantUid, string $day, string $restriction, string $note, string $actorUid): array {
        $assistantUid = trim($assistantUid);
        if ($assistantUid === '') throw new \InvalidArgumentException('Die Assistenz-UID ist erforderlich.');
        $day = $this->validateDay($day);
        $restriction = $this->validateRestriction($restriction);
        $note = trim($note);
        if (strlen($note) > 500) throw new \InvalidArgumentException('Die Notiz darf höchstens 500 Zeichen lang sein.');
        // Dubletten-Schlüssel (Assistenz, Tag, Einschränkung): exakt gleiche Kombination wird nicht erneut angelegt
        if ($this->store->findExisting($assistantUid, $day, $restriction) !== null) throw new \InvalidArgumentException('Es existiert bereits eine Kapazität für diese Assistenz an diesem Tag mit dieser Einschränkung.');
        $now = (new \DateTimeImmutable())->format(DATE_ATOM);
        return $this->store->insert([
            'assistant_uid' => $assistantUid,
            'day' => new \DateTimeImmutable($day),
            'restriction' => $restriction,
            'note' => $note === '' ? null : $note,
            'created_by' => $actorUid,
            'created_at' => new \DateTimeImmutable($now),
            'updated_at' => new \DateTimeImmutable($now),
        ]);
    }

    /** @param list<array{uid:string,day:string,restriction?:string,note?:string}> $entries @return list<array> */
    public function createBulk(array $entries, string $actorUid): array {
        $created = [];
        foreach ($entries as $entry) {
            if (!is_array($entry)) throw new \InvalidArgumentException('Jeder Kapazitätseintrag muss ein Objekt sein.');
            $created[] = $this->create((string)($entry['uid'] ?? ''), (string)($entry['day'] ?? ''), (string)($entry['restriction'] ?? ''), (string)($entry['note'] ?? ''), $actorUid);
        }
        return $created;
    }

    public function delete(int $id, string $currentUid, bool $office): void {
        $row = $this->store->get($id);
        if ($row === null) throw new \DomainException('Kapazität nicht gefunden.');
        if (!$office && (string)$row['assistant_uid'] !== $currentUid) throw new \DomainException('Nur die eigene Kapazität oder das Büro dürfen löschen.');
        $this->store->delete($id);
    }

    /**
     * Maschinenlesbarer Export aller eigenen Kapazitätsmeldungen (Art. 20 DSGVO / EU Data Act).
     * Nur Einträge der aufrufenden UID; Format json oder csv.
     *
     * @return array{content: string, filename: string, content_type: string}
     */
    public function export(string $assistantUid, string $format): array {
        if (!in_array($format, ['json', 'csv'], true)) {
            throw new \InvalidArgumentException('Ungültiges Exportformat.');
        }

        $rows = array_map(
            static fn(array $row): array => [
                'id' => (int)$row['id'],
                'assistant_uid' => (string)$row['assistant_uid'],
                'day' => $row['day'] instanceof \DateTimeInterface ? $row['day']->format('Y-m-d') : (string)$row['day'],
                'restriction' => (string)$row['restriction'],
                'note' => $row['note'] === null ? '' : (string)$row['note'],
                'created_at' => $row['created_at'] instanceof \DateTimeInterface ? $row['created_at']->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM) : (string)($row['created_at'] ?? ''),
                'updated_at' => $row['updated_at'] instanceof \DateTimeInterface ? $row['updated_at']->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM) : (string)($row['updated_at'] ?? ''),
            ],
            $this->store->listForUids([$assistantUid]),
        );

        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        if ($format === 'csv') {
            $handle = fopen('php://temp', 'r+');
            fputcsv($handle, ['id', 'assistant_uid', 'day', 'restriction', 'note', 'created_at', 'updated_at'], ',', '"', '\\');
            foreach ($rows as $row) {
                fputcsv($handle, $row, ',', '"', '\\');
            }
            rewind($handle);
            $content = (string)stream_get_contents($handle);
            fclose($handle);

            return [
                'content' => $content,
                'filename' => sprintf('flz_kapazitaet-export-%s-%s.csv', $assistantUid, $now->format('Y-m-d')),
                'content_type' => 'text/csv; charset=utf-8',
            ];
        }

        $payload = [
            'app' => 'flz_kapazitaet',
            'format' => 'json',
            'exported_at' => $now->format('c'),
            'assistant_uid' => $assistantUid,
            'count' => count($rows),
            'capacities' => $rows,
        ];

        return [
            'content' => (string)json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'filename' => sprintf('flz_kapazitaet-export-%s-%s.json', $assistantUid, $now->format('Y-m-d')),
            'content_type' => 'application/json; charset=utf-8',
        ];
    }
}
