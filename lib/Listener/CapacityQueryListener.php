<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Listener;

use OCA\FlzKapazitaet\PublicApi\V1\CapacityInterval;
use OCA\FlzKapazitaet\PublicApi\V1\CapacityQueryEvent;
use OCA\FlzKapazitaet\Repository\CapacityStore;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/** Beantwortet CapacityQueryEvent aus der eigenen Tabelle (nur angefragte UIDs und überlappende Tage). */
final class CapacityQueryListener implements IEventListener {
    public function __construct(private CapacityStore $store) {}

    public function handle(Event $event): void {
        if (!$event instanceof CapacityQueryEvent) return;
        $rows = $this->store->listForUids($event->employeeUids(), $event->start()->format('Y-m-d'), $event->end()->format('Y-m-d'));
        foreach ($rows as $row) {
            $day = $row['day'] instanceof \DateTimeInterface ? $row['day']->format('Y-m-d') : (string)$row['day'];
            $event->add(new CapacityInterval((string)$row['assistant_uid'], $day, (string)$row['restriction'], $row['note'] === null ? null : (string)$row['note']));
        }
    }
}
