<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\PublicApi\V1;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Öffentlicher V1-Vertrag: eine Meldung bereits geplanter Belastung (Wert Objekt)
 * einer Assistenz in einem Zeitraum, aus einer Quell-App (z. B. flzplaner,
 * flzcalendar, flzurlaub). hoursHundredths ist die geplante Dauer in
 * Hundertstel Stunden. Additiv V1: $days meldet Urlaub als reine Tageszahl;
 * die Umrechnung in Stunden (Urlaubstagswert pro DPA-AS, Default Absicherung ÷ 30)
 * erfolgt im Consumer flz_kapazitaet. Mindestens eine der beiden Angaben > 0.
 */
final class PlannedLoadInterval {
    public const CONTRACT_VERSION = Contract::VERSION;

    public function __construct(
        private string $employeeUid,
        private string $source,
        private DateTimeImmutable $start,
        private DateTimeImmutable $end,
        private int $hoursHundredths,
        private ?int $days = null,
    ) {
        if (trim($employeeUid) === '') throw new InvalidArgumentException('Ungültige Mitarbeiter-UID.');
        if (trim($source) === '') throw new InvalidArgumentException('Ungültige Quelle.');
        if ($end <= $start) throw new InvalidArgumentException('Ungültiger Zeitraum.');
        if ($hoursHundredths < 0) throw new InvalidArgumentException('Geplante Stunden dürfen nicht negativ sein.');
        if ($days !== null && $days <= 0) throw new InvalidArgumentException('Urlaubstage müssen positiv sein.');
        if ($hoursHundredths <= 0 && $days === null) throw new InvalidArgumentException('Geplante Stunden müssen positiv sein.');
    }

    public function contractVersion(): string { return self::CONTRACT_VERSION; }
    public function employeeUid(): string { return $this->employeeUid; }
    /** App-ID der meldenden Quell-App, z. B. „flzplaner". */
    public function source(): string { return $this->source; }
    public function start(): DateTimeImmutable { return $this->start; }
    public function end(): DateTimeImmutable { return $this->end; }
    public function hoursHundredths(): int { return $this->hoursHundredths; }
    /** Additiv: Urlaub als Tageszahl; null bei reinen Stund Meldungen. */
    public function days(): ?int { return $this->days; }

    public function overlaps(DateTimeImmutable $start, DateTimeImmutable $end): bool {
        return $start < $this->end && $end > $this->start;
    }

    /** @return array{uid:string,source:string,start:string,end:string,hours_hundredths:int,days:?int} */
    public function toArray(): array {
        return [
            'uid' => $this->employeeUid,
            'source' => $this->source,
            'start' => $this->start->format(DATE_ATOM),
            'end' => $this->end->format(DATE_ATOM),
            'hours_hundredths' => $this->hoursHundredths,
            'days' => $this->days,
        ];
    }
}
