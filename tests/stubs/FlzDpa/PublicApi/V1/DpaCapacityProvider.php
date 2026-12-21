<?php

declare(strict_types=1);

namespace OCA\FlzDpa\PublicApi\V1;

/** Test-Stub des Vertrags-Providers; Payload über den Konstruktor steuerbar. */
final class DpaCapacityProvider {
    public const CONTRACT = 'dpa-case-capacity';

    public function __construct(private mixed $payload = ['contract' => 'dpa-case-capacity', 'version' => '1.0', 'cases' => []]) {}

    public function capacityRecords(): array {
        if ($this->payload instanceof \Throwable) throw $this->payload;
        return $this->payload;
    }
}
