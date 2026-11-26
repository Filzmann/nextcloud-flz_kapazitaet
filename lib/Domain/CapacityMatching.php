<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Domain;

/**
 * Abgleichregel Kapazität <-> Schicht (in der Instanz-Zeitzone):
 * - Ein Tag (Y-m-d) umfasst den Kalendertag 00:00 bis Folgetag 00:00 Uhr; eine Schicht zählt zu dem Tag, wenn sie ihn überlappt.
 * - Einschränkung leer = alle Schichten an dem Tag; sonst kanonische Komma-Liste aus frueh/spaet/tag/nacht (ODER: ein Bestandteil genügt).
 * - nacht = mehr als die Hälfte der Schichtdauer liegt zwischen 00:00 und 06:00 Uhr (identisch zur Tag/Nacht-Regel in flz_akut); tag = nicht nacht.
 * - frueh = Schichtbeginn vor 12:00 Uhr; spaet = Schichtbeginn ab 12:00 Uhr.
 */
final class CapacityMatching {
    public const RESTRICTIONS = ['frueh', 'spaet', 'tag', 'nacht'];
    public const RESTRICTION_LABELS = ['frueh' => 'früh', 'spaet' => 'spät', 'tag' => 'Tag', 'nacht' => 'Nacht'];

    public static function nightOverlapSeconds(\DateTimeImmutable $start, \DateTimeImmutable $end, string $tz): int {
        if ($end <= $start) return 0;
        $z = new \DateTimeZone($tz);
        $night = 0;
        $cursor = $start;
        while ($cursor < $end) {
            $local = $cursor->setTimezone($z);
            $dayStart = new \DateTimeImmutable($local->format('Y-m-d') . ' 00:00:00', $z);
            $nightEnd = $dayStart->modify('+6 hours');
            $overlap = min($end->getTimestamp(), $nightEnd->getTimestamp()) - max($start->getTimestamp(), $dayStart->getTimestamp());
            if ($overlap > 0) $night += $overlap;
            $cursor = $dayStart->modify('+1 day');
        }
        return $night;
    }

    public static function isNight(\DateTimeImmutable $start, \DateTimeImmutable $end, string $tz): bool {
        if ($end <= $start) return false;
        return self::nightOverlapSeconds($start, $end, $tz) * 2 > ($end->getTimestamp() - $start->getTimestamp());
    }

    /**
     * Normalisiert eine Einschränkung zur kanonischen Komma-Liste (Reihenfolge wie RESTRICTIONS,
     * ohne Duplikate, kleingeschrieben). Leer bleibt '' (alle Schichten). null = ungültig.
     */
    public static function normalizeRestriction(string $raw): ?string {
        $r = strtolower(trim($raw));
        if ($r === '') return '';
        $parts = array_values(array_unique(array_filter(array_map('trim', explode(',', $r)), static fn(string $p): bool => $p !== '')));
        $normalized = [];
        foreach (self::RESTRICTIONS as $allowed) {
            if (in_array($allowed, $parts, true)) $normalized[] = $allowed;
        }
        if (count($normalized) !== count($parts)) return null;
        return implode(',', $normalized);
    }

    public static function restrictionMatches(string $restriction, \DateTimeImmutable $start, \DateTimeImmutable $end, string $tz): bool {
        $r = strtolower(trim($restriction));
        if ($r === '') return true;
        $parts = array_map('trim', explode(',', $r));
        foreach ($parts as $part) {
            if (!in_array($part, self::RESTRICTIONS, true)) return false;
        }
        $startLocal = $start->setTimezone(new \DateTimeZone($tz));
        $hour = (int)$startLocal->format('G');
        $night = null;
        foreach ($parts as $part) {
            $night ??= self::isNight($start, $end, $tz);
            $matches = match ($part) {
                'nacht' => $night,
                'tag' => !$night,
                'frueh' => $hour < 12,
                'spaet' => $hour >= 12,
            };
            if ($matches) return true;
        }
        return false;
    }

    public static function matchesShift(string $day, string $restriction, string $startsAt, string $endsAt, string $tz): bool {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) return false;
        try {
            $z = new \DateTimeZone($tz);
            $dayStart = new \DateTimeImmutable($day . ' 00:00:00', $z);
            $dayEnd = $dayStart->modify('+1 day');
            $start = new \DateTimeImmutable($startsAt);
            $end = new \DateTimeImmutable($endsAt);
        } catch (\Throwable) {
            return false;
        }
        if ($end <= $start) return false;
        if (!($start < $dayEnd && $end > $dayStart)) return false;
        return self::restrictionMatches($restriction, $start, $end, $tz);
    }
}
