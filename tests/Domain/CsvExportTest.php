<?php

declare(strict_types=1);

namespace {

use OCA\FlzKapazitaet\Domain\CsvExport;

$fail = static function (string $message): void { throw new RuntimeException($message); };

$rows = [
    ['assistant_uid' => 'alice', 'day' => '2026-11-27', 'restriction' => 'nacht', 'note' => 'nur bis 22 Uhr', 'created_by' => 'office1', 'created_at' => '2026-11-26T10:00:00+00:00'],
    ['assistant_uid' => 'bob', 'day' => '2026-11-28', 'restriction' => '', 'note' => null, 'created_by' => 'bob', 'created_at' => '2026-11-26T11:00:00+00:00'],
    ['assistant_uid' => 'carl', 'day' => '2026-12-01', 'restriction' => 'frueh', 'note' => "Zeile\nmit Umbruch, \"Anführungszeichen\"; Semikolon", 'created_by' => 'office1', 'created_at' => '2026-11-26T12:00:00+00:00'],
];
$csv = CsvExport::capacities($rows);
$lines = explode("\n", rtrim($csv, "\n"));
if ($lines[0] !== 'assistant_uid;day;restriction;note;created_by;created_at') $fail('CSV-Header falsch: ' . $lines[0]);
if (count($lines) !== 5) $fail('CSV muss Header + 3 Datensätze (davon einer mit eingebettetem Umbruch = 5 physische Zeilen) liefern, got ' . count($lines));
if ($lines[1] !== 'alice;2026-11-27;nacht;nur bis 22 Uhr;office1;2026-11-26T10:00:00+00:00') $fail('Datenzeile 1 falsch: ' . $lines[1]);
if ($lines[2] !== 'bob;2026-11-28;;;bob;2026-11-26T11:00:00+00:00') $fail('Leere Felder müssen leer bleiben: ' . $lines[2]);
// RFC4180: Feld mit Umbruch/Anführungszeichen/Semikolon muss gequotet werden und den Umbruch erhalten
if (!str_contains($csv, 'carl;2026-12-01;frueh;"Zeile' . "\n" . 'mit Umbruch, ""Anführungszeichen""; Semikolon";office1;2026-11-26T12:00:00+00:00')) $fail('CSV-Escaping falsch: ' . json_encode($csv));
// Rücklesen per fgetcsv (kanonischer Parser, beherrscht eingebettete Umbrüche in quotierten Feldern)
$stream = fopen('php://memory', 'r+');
fwrite($stream, $csv);
rewind($stream);
$records = [];
while (($record = fgetcsv($stream, 0, ';', '"', '\\')) !== false) $records[] = $record;
fclose($stream);
if (count($records) !== 4) $fail('CSV muss 4 Datensätze (Header + 3) parsen, got ' . count($records));
$all = array_merge(...$records);
if (count($all) !== 6 * 4) $fail('Gesamtparse muss 24 Felder liefern, got ' . count($all));
if ($all[3 * 6 + 3] !== "Zeile\nmit Umbruch, \"Anführungszeichen\"; Semikolon") $fail('Notiz-Feld nach Parse falsch: ' . json_encode($all[15]));
if (CsvExport::capacities([]) !== "assistant_uid;day;restriction;note;created_by;created_at\n") $fail('Leere Menge muss nur den Header liefern.');

echo "CsvExportTest: OK\n";
}
