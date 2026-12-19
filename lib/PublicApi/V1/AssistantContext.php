<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\PublicApi\V1;

use InvalidArgumentException;

/**
 * Öffentlicher V1-Vertrag: Kontext-Hinweis zu einer Assistenz (Wert Objekt) für die
 * Vorschlagsanzeige in flz_kapazitaet. Alle Angaben optional; Provider liefern nur,
 * was sie fachlich belegen können (z. B. Einstiegsdatum aus flzrecruitment, Team aus
 * der Organisation, DPA-Mitgliedschaft aus dem geplanten DPA-Modul).
 */
final class AssistantContext {
    public const CONTRACT_VERSION = Contract::VERSION;

    public function __construct(
        private string $employeeUid,
        private ?string $entryDate = null,
        private bool $dpa = false,
        private ?string $team = null,
    ) {
        if ($entryDate !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $entryDate)) throw new InvalidArgumentException('Ungültiges Einstiegsdatum.');
        if ($team !== null && (trim($team) === '' || strlen($team) > 100)) throw new InvalidArgumentException('Ungültiger Team-Name.');
        $this->team = $team === null ? null : trim($team);
    }

    public function contractVersion(): string { return self::CONTRACT_VERSION; }
    public function employeeUid(): string { return $this->employeeUid; }
    public function entryDate(): ?string { return $this->entryDate; }
    public function dpa(): bool { return $this->dpa; }
    public function team(): ?string { return $this->team; }

    /** @return array{entryDate: ?string, dpa: bool, team: ?string} */
    public function toArray(): array {
        return ['entryDate' => $this->entryDate, 'dpa' => $this->dpa, 'team' => $this->team];
    }
}
