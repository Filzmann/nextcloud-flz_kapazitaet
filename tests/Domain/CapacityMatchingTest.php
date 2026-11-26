<?php

declare(strict_types=1);

namespace {

use OCA\FlzKapazitaet\Domain\CapacityMatching;

$tz = 'Europe/Berlin';
$check = static function (bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); };

// Nacht-Regel: 22:00–06:00 = Nacht (genau die Hälfte ist nicht mehr als die Hälfte? 8h Schicht, 6h Nacht -> > Hälfte? 6*2=12 > 8 ja)
$check(CapacityMatching::isNight(new DateTimeImmutable('2026-11-26 22:00:00', new DateTimeZone($tz)), new DateTimeImmutable('2026-11-27 06:00:00', new DateTimeZone($tz)), $tz), '22:00–06:00 muss Nacht sein (6h von 8h in 00–06).');
// 20:00–02:00 = Tag (2h von 6h in 00–06)
$check(!CapacityMatching::isNight(new DateTimeImmutable('2026-11-26 20:00:00', new DateTimeZone($tz)), new DateTimeImmutable('2026-11-27 02:00:00', new DateTimeZone($tz)), $tz), '20:00–02:00 muss Tag sein.');
// 23:00–07:00 = Nacht (6h von 8h)
$check(CapacityMatching::isNight(new DateTimeImmutable('2026-11-26 23:00:00', new DateTimeZone($tz)), new DateTimeImmutable('2026-11-27 07:00:00', new DateTimeZone($tz)), $tz), '23:00–07:00 muss Nacht sein.');
// 00:00–06:00 Grenzfall: 6h von 6h -> Nacht
$check(CapacityMatching::isNight(new DateTimeImmutable('2026-11-27 00:00:00', new DateTimeZone($tz)), new DateTimeImmutable('2026-11-27 06:00:00', new DateTimeZone($tz)), $tz), '00:00–06:00 muss Nacht sein.');
// 06:00–12:00 -> Tag (0h Nacht)
$check(!CapacityMatching::isNight(new DateTimeImmutable('2026-11-27 06:00:00', new DateTimeZone($tz)), new DateTimeImmutable('2026-11-27 12:00:00', new DateTimeZone($tz)), $tz), '06:00–12:00 muss Tag sein.');
// Genau Hälfte Nacht (z. B. 21:00–03:00 = 3h von 6h) -> nicht Nacht (nicht mehr als die Hälfte)
$check(!CapacityMatching::isNight(new DateTimeImmutable('2026-11-26 21:00:00', new DateTimeZone($tz)), new DateTimeImmutable('2026-11-27 03:00:00', new DateTimeZone($tz)), $tz), '21:00–03:00 (genau Hälfte) muss Tag sein.');

// matchesShift: Tag-Überlappung
$check(CapacityMatching::matchesShift('2026-11-26', '', '2026-11-26T08:00:00+01:00', '2026-11-26T16:00:00+01:00', $tz), 'Schicht am selben Tag muss passen (leer).');
$check(CapacityMatching::matchesShift('2026-11-26', '', '2026-11-26T22:00:00+01:00', '2026-11-27T06:00:00+01:00', $tz), 'Nachtschicht über Mitternacht muss zum Vortag passen.');
$check(!CapacityMatching::matchesShift('2026-11-27', '', '2026-11-26T08:00:00+01:00', '2026-11-26T16:00:00+01:00', $tz), 'Schicht am Vortag darf nicht zum Folgetag passen.');
$check(CapacityMatching::matchesShift('2026-11-27', '', '2026-11-26T22:00:00+01:00', '2026-11-27T06:00:00+01:00', $tz), 'Überlappung nach Mitternacht zählt zum Folgetag.');
$check(!CapacityMatching::matchesShift('2026-11-26', '', '2026-11-27T00:00:00+01:00', '2026-11-27T08:00:00+01:00', $tz), 'Schicht erst ab Folgetag 00:00 zählt nicht zum Vortag.');
$check(!CapacityMatching::matchesShift('2026-11-26', '', '2026-11-26T16:00:00+01:00', '2026-11-26T16:00:00+01:00', $tz), 'Leere Schicht (end<=start) darf nicht passen.');
$check(!CapacityMatching::matchesShift('26.11.2026', '', '2026-11-26T08:00:00+01:00', '2026-11-26T16:00:00+01:00', $tz), 'Ungültiges Tagesformat darf nicht passen.');

// Einschränkungen
$check(CapacityMatching::matchesShift('2026-11-26', 'nacht', '2026-11-26T22:00:00+01:00', '2026-11-27T06:00:00+01:00', $tz), 'nacht muss zur Nachtschicht passen.');
$check(!CapacityMatching::matchesShift('2026-11-26', 'nacht', '2026-11-26T08:00:00+01:00', '2026-11-26T16:00:00+01:00', $tz), 'nacht darf nicht zur Tagschicht passen.');
$check(CapacityMatching::matchesShift('2026-11-26', 'tag', '2026-11-26T08:00:00+01:00', '2026-11-26T16:00:00+01:00', $tz), 'tag muss zur Tagschicht passen.');
$check(!CapacityMatching::matchesShift('2026-11-26', 'tag', '2026-11-26T22:00:00+01:00', '2026-11-27T06:00:00+01:00', $tz), 'tag darf nicht zur Nachtschicht passen.');
$check(CapacityMatching::matchesShift('2026-11-26', 'frueh', '2026-11-26T06:00:00+01:00', '2026-11-26T14:00:00+01:00', $tz), 'frueh muss zu Beginn vor 12:00 passen.');
$check(!CapacityMatching::matchesShift('2026-11-26', 'frueh', '2026-11-26T12:00:00+01:00', '2026-11-26T20:00:00+01:00', $tz), 'frueh darf nicht zu Beginn ab 12:00 passen.');
$check(CapacityMatching::matchesShift('2026-11-26', 'spaet', '2026-11-26T12:00:00+01:00', '2026-11-26T20:00:00+01:00', $tz), 'spaet muss zu Beginn ab 12:00 passen.');
$check(!CapacityMatching::matchesShift('2026-11-26', 'spaet', '2026-11-26T06:00:00+01:00', '2026-11-26T14:00:00+01:00', $tz), 'spaet darf nicht zu Beginn vor 12:00 passen.');
$check(!CapacityMatching::matchesShift('2026-11-26', 'unsinn', '2026-11-26T08:00:00+01:00', '2026-11-26T16:00:00+01:00', $tz), 'Unbekannte Einschränkung darf nicht passen.');

// Kombinierte Einschränkungen: kanonische Komma-Liste, ODER-Semantik
$check(CapacityMatching::normalizeRestriction('') === '', 'Leer bleibt leer (alle Schichten).');
$check(CapacityMatching::normalizeRestriction(' NACHT , frueh ') === 'frueh,nacht', 'Kombination muss kanonisch sortiert normalisiert werden.');
$check(CapacityMatching::normalizeRestriction('frueh,frueh') === 'frueh', 'Duplikate müssen entfernt werden.');
$check(CapacityMatching::normalizeRestriction('spaet,nacht') === 'spaet,nacht', 'spaet,nacht muss stabil bleiben.');
$check(CapacityMatching::normalizeRestriction('unsinn') === null, 'Ungültige Einschränkung -> null.');
$check(CapacityMatching::normalizeRestriction('frueh,unsinn') === null, 'Ungültiger Bestandteil in Kombination -> null.');
$check(CapacityMatching::matchesShift('2026-11-26', 'frueh,nacht', '2026-11-26T22:00:00+01:00', '2026-11-27T06:00:00+01:00', $tz), 'frueh,nacht muss zur Nachtschicht passen (Nacht-Anteil).');
$check(CapacityMatching::matchesShift('2026-11-26', 'frueh,nacht', '2026-11-26T08:00:00+01:00', '2026-11-26T16:00:00+01:00', $tz), 'frueh,nacht muss zur Frühschicht passen (Früh-Anteil, ODER).');
$check(!CapacityMatching::matchesShift('2026-11-26', 'frueh,nacht', '2026-11-26T14:00:00+01:00', '2026-11-26T22:00:00+01:00', $tz), 'frueh,nacht darf nicht zur reinen Spätschicht passen (kein Bestandteil greift).');
$check(CapacityMatching::matchesShift('2026-11-26', 'spaet,nacht', '2026-11-26T22:00:00+01:00', '2026-11-27T06:00:00+01:00', $tz), 'spaet,nacht muss zur Nachtschicht passen.');
$check(CapacityMatching::matchesShift('2026-11-26', 'spaet,nacht', '2026-11-26T14:00:00+01:00', '2026-11-26T22:00:00+01:00', $tz), 'spaet,nacht muss zur Spätschicht passen (Spät-Anteil, ODER).');
$check(!CapacityMatching::matchesShift('2026-11-26', 'frueh,unsinn', '2026-11-26T08:00:00+01:00', '2026-11-26T16:00:00+01:00', $tz), 'Kombination mit ungültigem Bestandteil darf nicht passen.');

// Zeitzonen-Effekt: 22:00 UTC = 23:00 Berlin -> frueh greift nicht, spaet schon
$check(CapacityMatching::matchesShift('2026-11-26', 'spaet', '2026-11-26T22:00:00+00:00', '2026-11-27T04:00:00+00:00', $tz), '22:00 UTC ist 23:00 Berlin -> spaet.');
$check(!CapacityMatching::matchesShift('2026-11-26', 'frueh', '2026-11-26T22:00:00+00:00', '2026-11-27T04:00:00+00:00', $tz), '22:00 UTC ist 23:00 Berlin -> nicht frueh.');

// DST-Edge: 2026-03-29 Sommerzeitbeginn in Berlin; 2026-03-28 22:00–2026-03-29 06:00 = 7h reale Dauer, 6h Nacht -> Nacht
$check(CapacityMatching::isNight(new DateTimeImmutable('2026-03-28 22:00:00', new DateTimeZone($tz)), new DateTimeImmutable('2026-03-29 06:00:00', new DateTimeZone($tz)), $tz), 'DST-Woche: 22:00–06:00 über Sommerzeitbeginn muss Nacht bleiben.');

echo "CapacityMatchingTest: OK\n";
}
