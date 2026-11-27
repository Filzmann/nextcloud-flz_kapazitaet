<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) { class Event {} }
    if (!interface_exists(IEventListener::class)) { interface IEventListener { public function handle(Event $event): void; } }
}
namespace OCP\Navigation\Events {
    if (!class_exists(LoadAdditionalEntriesEvent::class)) { class LoadAdditionalEntriesEvent extends \OCP\EventDispatcher\Event {} }
}
namespace OCP {
    if (!interface_exists(IUser::class)) { interface IUser {} }
    if (!interface_exists(IUserSession::class)) { interface IUserSession { public function getUser(): ?IUser; } }
    if (!interface_exists(IURLGenerator::class)) {
        interface IURLGenerator {
            public function linkToRoute(string $routeName, array $arguments = []): string;
            public function imagePath(string $appName, string $file): string;
        }
    }
    if (!interface_exists(INavigationManager::class)) {
        interface INavigationManager {
            public const TYPE_APPS = 'link';
            public function add(callable $entry): void;
        }
    }
}
namespace OCP\App {
    if (!interface_exists(IAppManager::class)) { interface IAppManager { public function isEnabledForUser($appId, $user = null); } }
}

namespace {
    use OCA\FlzKapazitaet\Listener\StandaloneNavigationListener;
    use OCP\App\IAppManager;
    use OCP\EventDispatcher\Event;
    use OCP\INavigationManager;
    use OCP\IURLGenerator;
    use OCP\IUser;
    use OCP\IUserSession;
    use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

    require_once __DIR__ . '/bootstrap.php';

    $user = new class implements IUser {};
    $session = new class($user) implements IUserSession {
        public function __construct(private ?IUser $user) {}
        public function getUser(): ?IUser { return $this->user; }
    };
    $apps = new class implements IAppManager {
        public bool $suiteEnabled = false;
        public function isEnabledForUser($appId, $user = null): bool {
            return $appId === 'orgsuite' && $this->suiteEnabled;
        }
    };
    $navigation = new class implements INavigationManager {
        public array $entries = [];
        public function add(callable $entry): void { $this->entries[] = $entry; }
    };
    $url = new class implements IURLGenerator {
        public function linkToRoute(string $routeName, array $arguments = []): string {
            return '/route/' . $routeName;
        }
        public function imagePath(string $appName, string $file): string {
            return '/image/' . $appName . '/' . $file;
        }
    };

    $listener = new StandaloneNavigationListener($session, $apps, $navigation, $url, new \OCA\FlzKapazitaet\Tests\Support\FakeL10N());
    $listener->handle(new Event());
    if ($navigation->entries !== []) {
        throw new RuntimeException('Ein fremdes Event registriert Kapazitaet-Navigation.');
    }

    $listener->handle(new LoadAdditionalEntriesEvent());
    $entry = ($navigation->entries[0] ?? static fn(): array => [])();
    if (($entry['id'] ?? null) !== 'flz_kapazitaet'
        || ($entry['name'] ?? null) !== 'Kapazität'
        || ($entry['href'] ?? null) !== '/route/flz_kapazitaet.page.index'
        || ($entry['icon'] ?? null) !== '/image/flz_kapazitaet/app.svg'
        || ($entry['order'] ?? null) !== 87) {
        throw new RuntimeException('Kapazitaet erhaelt keinen Standalone-Einstieg.');
    }

    $apps->suiteEnabled = true;
    $listener->handle(new LoadAdditionalEntriesEvent());
    if (count($navigation->entries) !== 1) {
        throw new RuntimeException('Aktive OrgSuite unterdrueckt den Kapazitaet-Standalone-Einstieg nicht.');
    }

    // Guard: kein LocalBase im Listener (neue Apps duerfen LocalBase nicht nutzen)
    $listenerSource = (string)file_get_contents(dirname(__DIR__) . '/lib/Listener/StandaloneNavigationListener.php');
    if (str_contains($listenerSource, 'OCA\\LocalBase')) {
        throw new RuntimeException('StandaloneNavigationListener darf LocalBase nicht referenzieren.');
    }

    echo "flz_kapazitaet standalone navigation tests passed\n";
}
