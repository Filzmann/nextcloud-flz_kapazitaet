<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\BackgroundJob;

use OCA\FlzKapazitaet\Service\RetentionService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;

/** Täglicher Retention-Job: löscht Kapazitäten, deren Tag + Frist abgelaufen ist. */
final class RetentionJob extends TimedJob {
    public function __construct(ITimeFactory $clock, private RetentionService $retention) {
        parent::__construct($clock);
        $this->setInterval(86400);
    }

    protected function run($argument): void {
        $this->retention->deleteExpired(new \DateTimeImmutable('@' . $this->clock->getTime()));
    }
}
