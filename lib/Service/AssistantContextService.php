<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Service;

use OCA\FlzKapazitaet\PublicApi\V1\AssistantContextQueryEvent;
use OCP\EventDispatcher\IEventDispatcher;

/**
 * Liefert Kontext-Hinweise (Einstiegsdatum, DPA, Team) zu Assistenz-UIDs über den
 * öffentlichen V1-Eventvertrag AssistantContextQueryEvent. Fail-closed: ohne Listener
 * oder bei Fehlern bleibt die Map leer.
 */
final class AssistantContextService {
    public function __construct(private IEventDispatcher $events) {}

    /** @param list<string> $uids @return array<string, array{entryDate: ?string, dpa: bool, team: ?string}> */
    public function hintsFor(array $uids): array {
        $uids = array_values(array_unique(array_filter(array_map('strval', $uids))));
        if ($uids === []) return [];
        try {
            $event = new AssistantContextQueryEvent($uids);
            $this->events->dispatchTyped($event);
            $out = [];
            foreach ($event->contexts() as $uid => $context) $out[$uid] = $context->toArray();
            return $out;
        } catch (\Throwable) {
            return [];
        }
    }
}
