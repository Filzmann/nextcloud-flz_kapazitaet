<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) { class Event { public function __construct() {} } }
    if (!interface_exists(IEventDispatcher::class)) { interface IEventDispatcher { public function dispatchTyped(object $event): void; } }
}

namespace {

use OCA\FlzKapazitaet\PublicApi\V1\AssistantContext;
use OCA\FlzKapazitaet\PublicApi\V1\AssistantContextQueryEvent;
use OCA\FlzKapazitaet\Service\AssistantContextService;

$fail = static function (string $message): void { throw new RuntimeException($message); };

// Mit Listener: Provider-Kontexte landen in der uid->hint-Map
$dispatcherWith = static function (callable $listener): OCP\EventDispatcher\IEventDispatcher {
    return new class($listener) implements OCP\EventDispatcher\IEventDispatcher {
        public function __construct(private $listener) {}
        public function dispatchTyped(object $event): void { ($this->listener)($event); }
    };
};
$service = new AssistantContextService($dispatcherWith(function (AssistantContextQueryEvent $event): void {
    foreach ($event->employeeUids() as $uid) {
        if ($uid === 'alice') $event->add(new AssistantContext('alice', entryDate: '2026-10-01'));
        if ($uid === 'bob') $event->add(new AssistantContext('bob', team: 'West', dpa: true));
    }
}));
$hints = $service->hintsFor(['alice', 'bob', 'carl']);
if ($hints !== ['alice' => ['entryDate' => '2026-10-01', 'dpa' => false, 'team' => null], 'bob' => ['entryDate' => null, 'dpa' => true, 'team' => 'West']]) $fail('hintsFor muss Provider-Kontexte als Map liefern, got: ' . json_encode($hints));

// Ohne Listener (fail-closed): leere Map, kein Fehler
$service = new AssistantContextService($dispatcherWith(function (object $event): void {}));
if ($service->hintsFor(['alice']) !== []) $fail('Ohne Listener müssen die Hints leer bleiben.');

// Leere/ungültige Eingabe -> leere Map ohne Dispatch
if ($service->hintsFor([]) !== []) $fail('Leere UID-Liste muss leer liefern.');

echo "AssistantContextServiceTest: OK\n";
}
