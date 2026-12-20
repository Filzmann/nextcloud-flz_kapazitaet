<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) { class Event { public function __construct() {} } }
    if (!interface_exists(IEventListener::class)) { interface IEventListener { public function handle(Event $event): void; } }
}

namespace {

use OCA\FlzKapazitaet\Listener\DemoContentStateChangedListener;
use OCA\FlzKapazitaet\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCA\FlzKapazitaet\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
use OCP\EventDispatcher\Event;

$fail = static function (string $message): void { throw new RuntimeException($message); };

final class KapListenerPack implements DemoContentPackInterface {
    /** @var list<bool> */
    public array $setActiveCalls = [];
    public function packId(): string { return 'flz_kapazitaet-demo'; }
    public function install(): array { return []; }
    public function cleanup(): array { return []; }
    public function isActive(): bool { return false; }
    public function setActive(bool $active): void { $this->setActiveCalls[] = $active; }
}

$pack = new KapListenerPack();
$listener = new DemoContentStateChangedListener($pack);

$listener->handle(new DemoContentStateChangedEvent(true));
$listener->handle(new DemoContentStateChangedEvent(false));
if ($pack->setActiveCalls !== [true, false]) $fail('Der Listener muss den Event-Zustand 1:1 auf setActive() abbilden.');

$listener->handle(new Event());
if (count($pack->setActiveCalls) !== 2) $fail('Fremde Events dürfen den Demo-Content-Status nicht verändern.');

echo "DemoContentStateChangedListenerTest: OK\n";
}
