<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) {
        class Event {}
        interface IEventListener { public function handle(Event $event): void; }
    }
}
namespace OCP\Navigation\Events {
    if (!class_exists(LoadAdditionalEntriesEvent::class)) {
        class LoadAdditionalEntriesEvent extends \OCP\EventDispatcher\Event {}
    }
}
namespace OC {
    if (!class_exists(CapabilitiesManager::class)) {
        class CapabilitiesManager {
            public function registerCapability(callable $callable): void {}
            public function getCapabilities(bool $public = false, bool $initialState = false): array { return []; }
        }
    }
}
namespace OCP {
    if (!interface_exists(IUser::class)) {
        interface IUser { public function getUID(): string; }
    }
    if (!interface_exists(IUserSession::class)) {
        interface IUserSession { public function getUser(): ?IUser; }
    }
    if (!interface_exists(IURLGenerator::class)) {
        interface IURLGenerator {
            public function linkToRoute(string $routeName, array $arguments = []): string;
            public function imagePath(string $appName, string $file): string;
        }
    }
    // Korrekte NC-Schnittstelle: OCP\INavigationManager (nicht die Variante unter
    // OCP\Navigation), TYPE_APPS === 'link' wie im NC-Kern (lib/public/INavigationManager.php).
    if (!interface_exists(INavigationManager::class)) {
        interface INavigationManager {
            public const TYPE_APPS = 'link';
            public function add(callable $entry): void;
        }
    }
}
namespace OCP\App {
    if (!interface_exists(IAppManager::class)) {
        interface IAppManager { public function isEnabledForUser($appId, $user = null); }
    }
}

namespace {
    use OCA\FlzKapazitaet\Listener\StandaloneNavigationListener;
    use OCA\FlzKapazitaet\Tests\Support\FakeL10N;
    use OCP\App\IAppManager;
    use OC\CapabilitiesManager;
    use OCP\EventDispatcher\Event;
    use OCP\INavigationManager;
    use OCP\IURLGenerator;
    use OCP\IUser;
    use OCP\IUserSession;
    use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

    require_once __DIR__ . '/bootstrap.php';

    // Test fixtures
    $user = new class implements IUser { public function getUID(): string { return 'navigation-user'; } };
    $session = new class($user) implements IUserSession {
        public function __construct(private ?IUser $user) {}
        public function getUser(): ?IUser { return $this->user; }
    };
    $noSession = new class implements IUserSession {
        public function getUser(): ?IUser { return null; }
    };
    $url = new class implements IURLGenerator {
        public function linkToRoute(string $routeName, array $arguments = []): string { return '/route/' . $routeName; }
        public function imagePath(string $appName, string $file): string { return '/image/' . $appName . '/' . $file; }
    };

    function createAppManager(bool $orgsuiteEnabled): IAppManager {
        return new class($orgsuiteEnabled) implements IAppManager {
            public function __construct(private bool $enabled) {}
            public function isEnabledForUser($appId, $user = null): bool { return $this->enabled && $appId === 'orgsuite'; }
        };
    }

    /** Capabilities-Manager-Mock (optionally throwing). */
    function createCapabilitiesManager(array $capabilities, bool $throws = false): CapabilitiesManager {
        return new class($capabilities, $throws) extends CapabilitiesManager {
            public function __construct(private array $capabilities, private bool $throws) {}
            public function registerCapability(callable $callable): void {}
            public function getCapabilities(bool $public = false, bool $initialState = false): array {
                if ($this->throws) { throw new \RuntimeException('capabilities broken'); }
                return $this->capabilities;
            }
        };
    }

    function createNavigationManager(): INavigationManager {
        return new class implements INavigationManager {
            public array $entries = [];
            public function add(callable $entry): void { $this->entries[] = $entry; }
        };
    }

    function assertNavigationCount(INavigationManager $nav, int $expected, string $label): void {
        if (count($nav->entries) !== $expected) {
            throw new RuntimeException("$label: erwartet $expected Navigationseinträge, gefunden " . count($nav->entries));
        }
    }

    function assertNavigationEntry(INavigationManager $nav, int $index, array $expected, string $label): void {
        $entry = ($nav->entries[$index] ?? static fn(): array => [])();
        if ($entry !== $expected) {
            throw new RuntimeException("$label: Navigationseintrag weicht ab: " . var_export($entry, true));
        }
    }

    /** Exakt bisheriger Navigationseintrag der App (semantisch byte-identisch). */
    $expectedEntry = [
        'id' => 'flz_kapazitaet',
        'type' => INavigationManager::TYPE_APPS,
        'app' => 'flz_kapazitaet',
        'href' => '/route/flz_kapazitaet.page.index',
        'icon' => '/image/flz_kapazitaet/app.svg',
        'name' => 'Kapazität',
        'order' => 87,
    ];
    if (INavigationManager::TYPE_APPS !== 'link') {
        throw new RuntimeException('Stub-Vertrag verletzt: INavigationManager::TYPE_APPS muss \'link\' sein.');
    }

    // Test (0): fremdes Event wird ignoriert.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(false), $nav, createCapabilitiesManager([]), $url, new FakeL10N());
    $listener->handle(new Event());
    assertNavigationCount($nav, 0, 'Test (0) fremdes Event');

    // Test (0b): kein eingeloggter Nutzer -> keine Navigation.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($noSession, createAppManager(false), $nav, createCapabilitiesManager([]), $url, new FakeL10N());
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 0, 'Test (0b) ohne Session');

    // Test (a): orgsuite deaktiviert -> eigener Eintrag (bisheriges Verhalten).
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(false), $nav, createCapabilitiesManager([]), $url, new FakeL10N());
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 1, 'Test (a)');
    assertNavigationEntry($nav, 0, $expectedEntry, 'Test (a)');

    // Test (b): orgsuite aktiv + menu_enabled=true -> kein eigener Eintrag.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, createCapabilitiesManager(['orgsuite' => ['menu_enabled' => true]]), $url, new FakeL10N());
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 0, 'Test (b)');

    // Test (c): orgsuite aktiv + menu_enabled=false -> eigener Eintrag.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, createCapabilitiesManager(['orgsuite' => ['menu_enabled' => false]]), $url, new FakeL10N());
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 1, 'Test (c)');
    assertNavigationEntry($nav, 0, $expectedEntry, 'Test (c)');

    // Test (d): orgsuite aktiv + Capability-Zugriff wirft -> kein eigener Eintrag (defensiver Default).
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, createCapabilitiesManager([], throws: true), $url, new FakeL10N());
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 0, 'Test (d)');

    // Test (d2): orgsuite aktiv + Capability fehlt komplett -> kein eigener Eintrag.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, createCapabilitiesManager([]), $url, new FakeL10N());
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 0, 'Test (d2)');

    // Test (e): orgsuite aktiv + menu_enabled=true + menu_apps.flz enthält flz_kapazitaet -> kein eigener Eintrag.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, createCapabilitiesManager(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['flz' => ['flzcalendar', 'flz_kapazitaet'], 'br' => ['brtop']]]]), $url, new FakeL10N());
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 0, 'Test (e)');

    // Test (f): orgsuite aktiv + menu_enabled=true + menu_apps.flz ohne flz_kapazitaet -> eigener Eintrag (Fallback gegen stilles Verschwinden, SuiteMenu-Vertrag 2026-12-01).
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, createCapabilitiesManager(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['flz' => ['flzcalendar', 'flzplaner'], 'br' => ['brtop']]]]), $url, new FakeL10N());
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 1, 'Test (f)');
    assertNavigationEntry($nav, 0, $expectedEntry, 'Test (f)');

    // Test (g): orgsuite aktiv + menu_enabled=true + menu_apps fehlt (alte OrgSuite) -> kein eigener Eintrag (Abwärtskompatibilität).
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, createCapabilitiesManager(['orgsuite' => ['menu_enabled' => true]]), $url, new FakeL10N());
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 0, 'Test (g)');

    // Test (h): menu_enabled ist kein bool -> ungültige Capability, kein eigener Eintrag.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, createCapabilitiesManager(['orgsuite' => ['menu_enabled' => 'yes', 'menu_apps' => ['flz' => []]]]), $url, new FakeL10N());
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 0, 'Test (h)');

    // Test (i): null CapabilitiesManager (Fallback-Reader) + orgsuite deaktiviert -> eigener Eintrag.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(false), $nav, null, $url, new FakeL10N());
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 1, 'Test (i)');
    assertNavigationEntry($nav, 0, $expectedEntry, 'Test (i)');

    // Test (j): null CapabilitiesManager (Fallback-Reader) + orgsuite aktiv -> kein eigener Eintrag.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, null, $url, new FakeL10N());
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 0, 'Test (j)');

    // Guard: kein LocalBase im Listener (neue Apps duerfen LocalBase nicht nutzen)
    $listenerSource = (string)file_get_contents(dirname(__DIR__) . '/lib/Listener/StandaloneNavigationListener.php');
    if (str_contains($listenerSource, 'OCA\\\\LocalBase')) {
        throw new RuntimeException('StandaloneNavigationListener darf LocalBase nicht referenzieren.');
    }

    // Guard: korrekte NC-Schnittstelle OCP\INavigationManager, nicht die Variante unter OCP\Navigation
    if (str_contains($listenerSource, 'OCP\\Navigation\\INavigationManager')) {
        throw new RuntimeException('StandaloneNavigationListener muss OCP\\INavigationManager verwenden, nicht OCP\\Navigation\\INavigationManager.');
    }

    // info.xml: keine statische Navigation (sonst Duplikat zur OrgSuite-Liste)
    $info = (string)file_get_contents(dirname(__DIR__) . '/appinfo/info.xml');
    if (str_contains($info, '<navigations>')) {
        throw new RuntimeException('Statische Navigation würde den dynamischen Standalone-Vertrag duplizieren.');
    }

    echo "flz_kapazitaet standalone navigation tests passed\n";
}
