<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) { class Event { public function __construct() {} } }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzKapazitaet\PublicApi\V1\AssistantContext;
    use OCA\FlzKapazitaet\PublicApi\V1\AssistantContextQueryEvent;
    use OCA\FlzKapazitaet\PublicApi\V1\CapacityInterval;
    use OCA\FlzKapazitaet\PublicApi\V1\CapacityQueryEvent;
    use OCA\FlzKapazitaet\PublicApi\V1\Contract;

    $fail = static function (string $message): void { throw new RuntimeException($message); };

    // --- Versionshandshake: Contract-Klasse mit APP_ID/VERSION/supports ---
    if (Contract::APP_ID !== 'flz_kapazitaet') $fail('Contract::APP_ID muss flz_kapazitaet sein.');
    if (Contract::VERSION !== '1.0') $fail('Contract::VERSION muss 1.0 sein.');
    if (!Contract::supports('1.0')) $fail('Contract::supports muss die eigene VERSION 1.0 bestätigen.');
    foreach (['', '0.9', '1.1', '1.0.0', '2.0'] as $version) {
        if (Contract::supports($version)) $fail('Contract::supports darf fremde Version nicht bestätigen: ' . $version);
    }

    // --- Öffentliche Wert-Objekte tragen die Vertragsversion (additive Kopplung an den Handshake) ---
    if (CapacityInterval::CONTRACT_VERSION !== Contract::VERSION) $fail('CapacityInterval::CONTRACT_VERSION muss Contract::VERSION entsprechen.');
    if ((new CapacityInterval('alice', '2026-12-14'))->contractVersion() !== Contract::VERSION) $fail('CapacityInterval::contractVersion muss Contract::VERSION liefern.');
    if (AssistantContext::CONTRACT_VERSION !== Contract::VERSION) $fail('AssistantContext::CONTRACT_VERSION muss Contract::VERSION entsprechen.');
    if ((new AssistantContext('alice'))->contractVersion() !== Contract::VERSION) $fail('AssistantContext::contractVersion muss Contract::VERSION liefern.');

    // --- Fail-closed-Fehlersemantik der Event-Verträge ---
    $start = new DateTimeImmutable('2026-12-14T00:00:00+00:00');
    $end = new DateTimeImmutable('2026-12-15T00:00:00+00:00');
    try {
        new CapacityQueryEvent($end, $start, ['alice']);
        $fail('CapacityQueryEvent darf invertierten Zeitraum nicht akzeptieren.');
    } catch (InvalidArgumentException) {
    }
    // Ohne Listener bleibt das Ergebnis leer — gültiger Standalone-Zustand, keine Rechte, keine Fallback-Daten.
    $event = new CapacityQueryEvent($start, $end, ['alice']);
    if ($event->capacities() !== []) $fail('CapacityQueryEvent muss ohne Listener leer bleiben (fail-closed).');
    $event->add(new CapacityInterval('mallory', '2026-12-14')); // nicht angefragt -> ignoriert
    $event->add(new CapacityInterval('alice', '2026-12-24')); // außerhalb des Fensters -> ignoriert
    if ($event->capacities() !== []) $fail('Nicht angefragte UIDs und nicht überlappende Tage dürfen nicht aufgenommen werden.');
    $event->add(new CapacityInterval('alice', '2026-12-14', 'nacht'));
    if (count($event->capacities()) !== 1) $fail('Passende Kapazität muss aufgenommen werden.');

    $contextEvent = new AssistantContextQueryEvent(['alice']);
    if ($contextEvent->contexts() !== []) $fail('AssistantContextQueryEvent muss ohne Listener leer bleiben (fail-closed).');
    $contextEvent->add(new AssistantContext('mallory'));
    if ($contextEvent->contexts() !== []) $fail('Nicht angefragte UIDs dürfen nicht aufgenommen werden.');

    // --- InvalidArgument bei manipulierten Werten ---
    foreach ([['alice', '14.12.2026'], ['alice', '2026-12-14', 'bogus']] as $args) {
        try {
            new CapacityInterval(...$args);
            $fail('CapacityInterval akzeptiert ungültige Werte: ' . json_encode($args));
        } catch (InvalidArgumentException) {
        }
    }
    try {
        new AssistantContext('alice', '2026-12-14x');
        $fail('AssistantContext akzeptiert ungültiges Einstiegsdatum.');
    } catch (InvalidArgumentException) {
    }

    echo "PublicApiV1ContractTest: OK\n";
}
