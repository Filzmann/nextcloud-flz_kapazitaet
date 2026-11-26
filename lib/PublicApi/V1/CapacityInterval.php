<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\PublicApi\V1;

/**
 * Öffentlicher V1-Vertrag: eine Kapazitätsmeldung (Wert Objekt).
 * Tag ist ein Kalendertag (JJJJ-MM-TT); Einschränkung leer = alle Schichten des Tages,
 * sonst frueh/spaet/tag/nacht gemäß der Abgleichregel in OCA\FlzKapazitaet\Domain\CapacityMatching.
 */
final class CapacityInterval {
    public function __construct(
        private string $employeeUid,
        private string $day,
        private string $restriction = '',
        private ?string $note = null,
    ) {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) throw new \InvalidArgumentException('Ungültiger Kapazitätstag.');
        $r = strtolower(trim($restriction));
        if ($r !== '' && !in_array($r, ['frueh', 'spaet', 'tag', 'nacht'], true)) throw new \InvalidArgumentException('Ungültige Kapazitätseinschränkung.');
        $this->restriction = $r;
    }

    public function employeeUid(): string { return $this->employeeUid; }
    public function day(): string { return $this->day; }
    public function restriction(): string { return $this->restriction; }
    public function note(): ?string { return $this->note; }

    public function dayStartUtc(): \DateTimeImmutable { return new \DateTimeImmutable($this->day . ' 00:00:00', new \DateTimeZone('UTC')); }

    public function overlaps(\DateTimeImmutable $start, \DateTimeImmutable $end): bool {
        $dayStart = $this->dayStartUtc();
        $dayEnd = $dayStart->modify('+1 day');
        return $start < $dayEnd && $end > $dayStart;
    }

    /** @return array{uid:string,day:string,restriction:string,note:?string} */
    public function toArray(): array {
        return ['uid' => $this->employeeUid, 'day' => $this->day, 'restriction' => $this->restriction, 'note' => $this->note];
    }
}
