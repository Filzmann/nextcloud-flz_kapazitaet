<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\PublicApi\V1;

use OCP\EventDispatcher\Event;

/**
 * Öffentlicher V1-Vertrag: fragt aktivierte Provider synchron nach Kontext-Hinweisen
 * (Einstiegsdatum, DPA, Team im Büro) zu einer Menge von Assistenz-UIDs. Konsument ist
 * flz_kapazitaet selbst (Vorschlagliste); Provider (z. B. flzrecruitment, DPA-Modul)
 * fügen ausschließlich AssistantContext-Objekte für angefragte UIDs hinzu. Ohne
 * Listener bleibt das Ergebnis leer — ein gültiger Zustand, der keine Rechte erteilt.
 */
final class AssistantContextQueryEvent extends Event {
    /** @var array<string,true> */
    private array $employees;
    /** @var array<string,AssistantContext> */
    private array $contexts = [];

    /** @param list<string> $employeeUids */
    public function __construct(array $employeeUids) {
        parent::__construct();
        $this->employees = array_fill_keys(array_values(array_unique(array_filter(array_map('strval', $employeeUids)))), true);
    }

    /** @return list<string> */
    public function employeeUids(): array { return array_keys($this->employees); }

    public function add(AssistantContext $context): void {
        if (!isset($this->employees[$context->employeeUid()])) return;
        $this->contexts[$context->employeeUid()] = $context;
    }

    /** @return array<string,AssistantContext> */
    public function contexts(): array { return $this->contexts; }
}
