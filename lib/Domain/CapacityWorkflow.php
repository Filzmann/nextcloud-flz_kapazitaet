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
}
