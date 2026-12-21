<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Service;

use DateTimeImmutable;
use DateTimeZone;
use OCA\FlzKapazitaet\PublicApi\V1\PlannedLoadQueryEvent;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IConfig;
use Throwable;

/**
 * Konsumiert den öffentlichen V1-Vertrag „planned-load“: summieriert die von den
 * Quell-Apps (flzplaner, flzcalendar, flzurlaub) gemeldete bereits geplante
 * Belastung (Dienste, Termine, Urlaub) einer Assistenz in einem Zeitraum.
 * Fail-closed: ohne ladbare Vertragsklasse, bei ungültiger Eingabe oder
 * Dispatch-Fehlern wird 0 gemeldet (Standalone: keine geplante Belastung erkannt).
 */
final class PlannedLoadService {
    public function __construct(
        private IEventDispatcher $events,
        private IConfig $config,
    ) {}

    /**
     * @return array{planned_hundredths:int, vacation_days:int, sources:list<string>}
     *         planned_hundredths summiert nur die gemeldeten Stunden; Urlaubstage
     *         werden getrennt als vacation_days geführt (Umrechnung in Stunden
     *         erfolgt im Aufrufer, der den Urlaubstagswert pro DPA-AS kennt).
     */
    public function plannedLoadFor(string $uid, DateTimeImmutable $start, DateTimeImmutable $end): array {
        $uid = trim($uid);
        $empty = ['planned_hundredths' => 0, 'vacation_days' => 0, 'sources' => []];
        if ($uid === '' || $end <= $start || !class_exists(PlannedLoadQueryEvent::class)) {
            return $empty;
        }
        try {
            $event = new PlannedLoadQueryEvent($start, $end, [$uid]);
            $this->events->dispatchTyped($event);
            $loads = $event->loads();
        } catch (Throwable) {
            return $empty;
        }
        $planned = 0;
        $vacationDays = 0;
        $sources = [];
        foreach ($loads as $load) {
            if ($load->employeeUid() !== $uid) continue;
            $planned += $load->hoursHundredths();
            if ($load->days() !== null) {
                $vacationDays += $load->days();
            }
            $sources[] = $load->source();
        }
        $sources = array_values(array_unique($sources));
        sort($sources, SORT_STRING);
        return ['planned_hundredths' => $planned, 'vacation_days' => $vacationDays, 'sources' => $sources];
    }

    /**
     * Referenzzeitraum für den Abzug: der laufende Kalendermonat in der
     * Instanz-Zeitzone (config.php 'timezone', Fallback UTC).
     *
     * @return array{0:DateTimeImmutable,1:DateTimeImmutable}
     */
    public function currentMonth(): array {
        $tz = $this->timezone();
        $now = new DateTimeImmutable('now', new DateTimeZone($tz));
        $start = $now->modify('first day of this month')->setTime(0, 0, 0);
        $end = $now->modify('first day of next month')->setTime(0, 0, 0);
        return [$start, $end];
    }

    private function timezone(): string {
        $tz = trim($this->config->getSystemValueString('timezone', 'UTC'));
        return in_array($tz, DateTimeZone::listIdentifiers(), true) ? $tz : 'UTC';
    }
}
