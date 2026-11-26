<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Domain;

/** CSV-Export (Semikolon-getrennt, RFC4180-Quoting) der sichtbaren Kapazitäten. */
final class CsvExport {
    public const HEADER = 'assistant_uid;day;restriction;note;created_by;created_at';

    /** @param list<array> $rows @return string */
    public static function capacities(array $rows): string {
        $out = self::HEADER . "\n";
        foreach ($rows as $row) {
            $fields = [
                (string)($row['assistant_uid'] ?? ''),
                $row['day'] instanceof \DateTimeInterface ? $row['day']->format('Y-m-d') : (string)($row['day'] ?? ''),
                (string)($row['restriction'] ?? ''),
                (string)($row['note'] ?? ''),
                (string)($row['created_by'] ?? ''),
                (string)($row['created_at'] ?? ''),
            ];
            $line = '';
            foreach ($fields as $index => $field) {
                if ($index > 0) $line .= ';';
                if (str_contains($field, ';') || str_contains($field, '"') || str_contains($field, "\n") || str_contains($field, "\r")) {
                    $field = '"' . str_replace('"', '""', $field) . '"';
                }
                $line .= $field;
            }
            $out .= $line . "\n";
        }
        return $out;
    }
}
