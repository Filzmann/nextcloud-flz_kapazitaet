<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IUser::class)) { interface IUser { public function getUID(): string; } }
    if (!interface_exists(IUserSession::class)) { interface IUserSession { public function getUser(): ?IUser; } }
    if (!interface_exists(IGroupManager::class)) { interface IGroupManager { public function getUserGroupIds(IUser $user): array; public function groupExists(string $gid): bool; } }
    if (!interface_exists(IAppConfig::class)) { interface IAppConfig { public function getValueString(string $app, string $key, string $default = ''): string; public function setValueString(string $app, string $key, string $value): void; } }
}

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) { class Event {} }
    if (!interface_exists(IEventListener::class)) { interface IEventListener { public function handle(Event $event): void; } }
}

namespace OCA\FlzPermissionMatrix\PublicApi\V1 {
    if (!interface_exists(PermissionChangeHandler::class)) {
        interface PermissionChangeHandler {
            public function descriptor(): PermissionChangeHandlerDescriptor;
            public function supports(string $objectType, string $object, string $appId): bool;
            public function grant(string $object, string $appId, string $group): array;
            public function revoke(string $object, string $appId, string $group): array;
        }
    }
    if (!interface_exists(DetailedPermissionChangeHandler::class)) {
        interface DetailedPermissionChangeHandler extends PermissionChangeHandler {
            public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool;
            public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
            public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
        }
    }
    if (!class_exists(PermissionChangeHandlerDescriptor::class)) {
        final class PermissionChangeHandlerDescriptor {
            public function __construct(private string $appId, private string $displayName, private string $contractVersion, private array $capabilities) {}
            public function appId(): string { return $this->appId; }
            public function capabilities(): array { return $this->capabilities; }
        }
    }
    if (!class_exists(RegisterPermissionChangeHandlersEvent::class)) {
        final class RegisterPermissionChangeHandlersEvent extends \OCP\EventDispatcher\Event {
            public array $registered = [];
            public function register(PermissionChangeHandler $handler): void { $this->registered[$handler->descriptor()->appId()] = $handler; }
        }
    }
}

namespace {

use OCA\FlzKapazitaet\Permission\KapazitaetPermissionChangeHandler;
use OCA\FlzKapazitaet\Permission\KapazitaetPermissionChangeHandlerListener;
use OCA\FlzKapazitaet\Service\AccessService;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
use OCP\EventDispatcher\Event;

$fail = static function (string $message): void { throw new RuntimeException($message); };
$assertTrue = static function (bool $cond, string $message) use ($fail): void { if (!$cond) $fail($message); };
$assertSame = static function ($expected, $actual, string $message) use ($fail): void {
    if ($expected !== $actual) $fail($message . ' | erwartet: ' . var_export($expected, true) . ', erhalten: ' . var_export($actual, true));
};

$config = new class implements OCP\IAppConfig {
    public array $strings = [];
    public function getValueString(string $app, string $key, string $default = ''): string { return $this->strings[$key] ?? $default; }
    public function setValueString(string $app, string $key, string $value): void { $this->strings[$key] = $value; }
};
$groups = new class implements OCP\IGroupManager {
    public function getUserGroupIds(OCP\IUser $user): array { return []; }
    public function groupExists(string $gid): bool { return in_array($gid, ['Buero', 'EB', 'Sekretariat'], true); }
};
$session = new class implements OCP\IUserSession {
    public function getUser(): ?OCP\IUser { return null; }
};
$access = new AccessService($session, $groups, $config);
$handler = new KapazitaetPermissionChangeHandler($access);

// Descriptor + Supports
$assertSame('flz_kapazitaet', $handler->descriptor()->appId(), 'Descriptor-App-ID');
$assertSame(['right-change'], $handler->descriptor()->capabilities(), 'Descriptor-Capability');
$assertTrue($handler->supports('Kapazität', 'Alle', 'flz_kapazitaet'), 'supports eigene App');
$assertTrue(!$handler->supports('Kapazität', 'Alle', 'flzrooms'), 'supports fremde App abgelehnt');
$assertTrue($handler->supportsDetailed('Kapazität', 'Alle', 'capacity.read-all', 'flz_kapazitaet'), 'supportsDetailed Büro-Recht');
$assertTrue($handler->supportsDetailed('Kapazität', 'Alle', 'capacity.manage-all.delete', 'flz_kapazitaet'), 'supportsDetailed Lösch-Recht');
$assertTrue(!$handler->supportsDetailed('Kapazität', 'Eigene', 'capacity.read-own', 'flz_kapazitaet'), 'Self-Zeile bleibt read-only');
$assertTrue(!$handler->supportsDetailed('Einstellungen', 'Bürogruppen', 'office-groups.manage', 'flz_kapazitaet'), 'Admin-Zeile bleibt read-only');
$assertTrue(!$handler->supportsDetailed('Kapazität', 'Alle', 'unbekannt', 'flz_kapazitaet'), 'unbekanntes Recht abgelehnt');

// Base grant/revoke ohne Permission-Key -> DomainException
foreach (['grant', 'revoke'] as $method) {
    try {
        $handler->{$method}('Alle', 'flz_kapazitaet', 'Sekretariat');
        $fail('Base ' . $method . ' muss DomainException werfen');
    } catch (DomainException $e) {
        $assertTrue(true, '');
    }
}

// Default office_groups = Buero,EB
$assertSame(['Buero', 'EB'], $access->officeGroups(), 'Default office_groups');

// Revoke EB aus capacity.read-all
$result = $handler->revokeDetailed('Kapazität', 'Alle', 'capacity.read-all', 'flz_kapazitaet', 'EB');
$assertSame(['Buero', 'EB'], $result['before'], 'revoke before');
$assertSame(['Buero'], $result['after'], 'revoke after');
$assertSame(['Buero'], $access->officeGroups(), 'revoke persistiert nativ');
$assertSame('Buero', $config->strings['office_groups'], 'revoke schreibt CSV');

// Grant Sekretariat zu capacity.manage-all.write (gleicher Schlüssel office_groups)
$result = $handler->grantDetailed('Kapazität', 'Alle', 'capacity.manage-all.write', 'flz_kapazitaet', 'Sekretariat');
$assertSame(['Buero'], $result['before'], 'grant before');
$assertSame(['Buero', 'Sekretariat'], $result['after'], 'grant after');
$assertSame(['Buero', 'Sekretariat'], $access->officeGroups(), 'grant persistiert nativ');

// Idempotenz
$result = $handler->grantDetailed('Kapazität', 'Alle', 'capacity.read-all', 'flz_kapazitaet', 'Sekretariat');
$assertSame($result['before'], $result['after'], 'grant idempotent');

// capacity.manage-all.delete schreibt office_delete_groups (erbt default office_groups)
$assertSame(['Buero', 'Sekretariat'], $access->officeDeleteGroups(), 'delete erbt office_groups');
$result = $handler->revokeDetailed('Kapazität', 'Alle', 'capacity.manage-all.delete', 'flz_kapazitaet', 'Sekretariat');
$assertSame(['Buero', 'Sekretariat'], $result['before'], 'delete-revoke before');
$assertSame(['Buero'], $result['after'], 'delete-revoke after');
$assertSame('Buero', $config->strings['office_delete_groups'], 'delete-revoke schreibt eigenen Schlüssel');
$assertSame(['Buero', 'Sekretariat'], $access->officeGroups(), 'office_groups unberührt');

// Unbekannte Gruppe -> InvalidArgumentException, keine Änderung
$beforeStore = $config->strings['office_groups'];
try {
    $handler->grantDetailed('Kapazität', 'Alle', 'capacity.read-all', 'flz_kapazitaet', 'Unbekannt');
    $fail('Unbekannte Gruppe muss InvalidArgumentException werfen');
} catch (InvalidArgumentException $e) {
    $assertTrue(true, '');
}
$assertSame($beforeStore, $config->strings['office_groups'], 'Fehlerfall schreibt nicht');

// Unbekanntes Recht -> InvalidArgumentException
try {
    $handler->grantDetailed('Einstellungen', 'Bürogruppen', 'office-groups.manage', 'flz_kapazitaet', 'Sekretariat');
    $fail('Nicht schreibbares Recht muss InvalidArgumentException werfen');
} catch (InvalidArgumentException $e) {
    $assertTrue(true, '');
}

// Listener registriert den Handler am Event
$event = new RegisterPermissionChangeHandlersEvent();
$listener = new KapazitaetPermissionChangeHandlerListener($handler);
$assertTrue($listener instanceof \OCP\EventDispatcher\IEventListener, 'Listener erfüllt Eventvertrag');
$listener->handle(new Event());
$assertSame([], $event->handlers(), 'fremde Events werden ignoriert');
$listener->handle($event);
$assertSame($handler, $event->handlers()['flz_kapazitaet'] ?? null, 'Handler wird am right-change-Event registriert');

echo "Kapazitaet permission change handler tests passed\n";
}
