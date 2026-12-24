<?php

declare(strict_types=1);

namespace OCP\AppFramework {
    if (!class_exists(App::class)) {
        class App {
            public function __construct(string $appName, array $urlParams = []) {}
        }
    }
}

namespace OCP\AppFramework\Bootstrap {
    if (!interface_exists(IBootstrap::class)) { interface IBootstrap {} }
}

namespace OCP {
    if (!interface_exists(IUser::class)) {
        interface IUser {
            public function getUID(): string;
            public function getBackendClassName(): string;
            public function canChangePassword(): bool;
            public function canChangeDisplayName(): bool;
            public function setPassword(string $password): bool;
            public function setDisplayName(string $displayName): void;
            public function delete(): bool;
        }
    }
    if (!interface_exists(IUserManager::class)) {
        interface IUserManager {
            public function get(string $userId): ?IUser;
            public function createUser(string $uid, string $password): ?IUser;
            public function userExists(string $uid): bool;
        }
    }
    if (!interface_exists(IGroup::class)) {
        interface IGroup {
            public function getGID(): string;
            public function canAddUser(): bool;
            public function canRemoveUser(): bool;
            public function addUser(IUser $user): void;
            public function removeUser(IUser $user): void;
            public function inGroup(IUser $user): bool;
            /** @return list<IUser> */
            public function getUsers(): array;
            public function delete(): bool;
        }
    }
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager {
            public function isAdmin(string $uid): bool;
            public function get(string $gid): ?IGroup;
            public function createGroup(string $gid): ?IGroup;
        }
    }
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueString(string $appId, string $key, string $default = ''): string;
            public function setValueString(string $appId, string $key, string $value): void;
            public function deleteKey(string $appId, string $key): void;
            public function getValueBool(string $appId, string $key, bool $default = false): bool;
            public function setValueBool(string $appId, string $key, bool $value): void;
        }
    }
}

namespace {

use OCA\FlzKapazitaet\AppInfo\Application;
use OCA\FlzKapazitaet\Repository\CapacityStore;
use OCA\FlzKapazitaet\Service\KapazitaetDemoPackService;
use OCA\FlzKapazitaet\Tests\Support\InMemoryCapacityStore;
use OCA\FlzKapazitaet\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCA\FlzKapazitaet\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;

$fail = static function (string $message): void { throw new RuntimeException($message); };

final class KapDemoAppConfig implements OCP\IAppConfig {
    /** @var array<string, array<string, mixed>> */
    public array $values = [];
    public function getValueString(string $appId, string $key, string $default = ''): string { return (string)($this->values[$appId][$key] ?? $default); }
    public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    public function deleteKey(string $appId, string $key): void { unset($this->values[$appId][$key]); }
    public function getValueBool(string $appId, string $key, bool $default = false): bool { return (bool)($this->values[$appId][$key] ?? $default); }
    public function setValueBool(string $appId, string $key, bool $value): void { $this->values[$appId][$key] = $value; }
}

final class KapDemoUser implements OCP\IUser {
    public bool $deleted = false;
    public function __construct(public string $uid) {}
    public function getUID(): string { return $this->uid; }
    public function getBackendClassName(): string { return 'Database'; }
    public function canChangePassword(): bool { return true; }
    public function canChangeDisplayName(): bool { return true; }
    public function setPassword(string $password): bool { return true; }
    public function setDisplayName(string $displayName): void {}
    public function delete(): bool { $this->deleted = true; return true; }
}

final class KapDemoUserManager implements OCP\IUserManager {
    /** @var array<string, KapDemoUser> */
    public array $users = [];
    public function get(string $userId): ?OCP\IUser {
        $user = $this->users[$userId] ?? null;
        return $user === null || $user->deleted ? null : $user;
    }
    public function createUser(string $uid, string $password): ?OCP\IUser {
        $user = new KapDemoUser($uid);
        $this->users[$uid] = $user;
        return $user;
    }
    public function userExists(string $uid): bool { return $this->get($uid) !== null; }
}

final class KapDemoGroup implements OCP\IGroup {
    /** @var array<string, OCP\IUser> */
    public array $members = [];
    public bool $deleted = false;
    public function __construct(public string $gid) {}
    public function getGID(): string { return $this->gid; }
    public function canAddUser(): bool { return true; }
    public function canRemoveUser(): bool { return true; }
    public function addUser(OCP\IUser $user): void { $this->members[$user->getUID()] = $user; }
    public function removeUser(OCP\IUser $user): void { unset($this->members[$user->getUID()]); }
    public function inGroup(OCP\IUser $user): bool { return isset($this->members[$user->getUID()]); }
    public function getUsers(): array { return array_values($this->members); }
    public function delete(): bool { $this->deleted = true; return true; }
}

final class KapDemoGroupManager implements OCP\IGroupManager {
    /** @var array<string, KapDemoGroup> */
    public array $groups = [];
    public function isAdmin(string $uid): bool { return false; }
    public function get(string $gid): ?OCP\IGroup { $g = $this->groups[$gid] ?? null; return $g === null || $g->deleted ? null : $g; }
    public function createGroup(string $gid): ?OCP\IGroup {
        $group = new KapDemoGroup($gid);
        $this->groups[$gid] = $group;
        return $group;
    }
}

$mkPack = static function (?KapDemoUserManager &$users = null, ?KapDemoGroupManager &$groups = null, ?KapDemoAppConfig &$config = null, ?CapacityStore &$store = null): array {
    $users = new KapDemoUserManager();
    $groups = new KapDemoGroupManager();
    $config = new KapDemoAppConfig();
    $store = new InMemoryCapacityStore();
    $accounts = new DemoAccountProvisioningService($users, $groups, $config);
    $pack = new KapazitaetDemoPackService($accounts, $store, $config);
    return [$pack, $accounts, $config, $store];
};

// Vertrag: Pack implementiert den gemeinsamen DC-01-Vertrag
[$pack] = $mkPack();
if (!($pack instanceof DemoContentPackInterface)) $fail('KapazitaetDemoPackService muss DemoContentPackInterface implementieren.');
if ($pack->packId() !== 'flz_kapazitaet-demo') $fail('packId muss flz_kapazitaet-demo sein.');
if ($pack->isActive()) $fail('Ohne Installation darf der Pack nicht aktiv sein.');

// Install: legt NUR synthetische Demo-Kapazitäten des Demokontos an und setzt den Status
[$pack, , $config, $store] = $mkPack($users, $groups, $config, $store);
$store->insert(['assistant_uid' => 'echte-assistenz', 'day' => new DateTimeImmutable('2026-01-05'), 'restriction' => '', 'note' => 'Fremddaten', 'created_by' => 'echte-assistenz', 'created_at' => new DateTimeImmutable(), 'updated_at' => new DateTimeImmutable()]);
$result = $pack->install();
if (!$pack->isActive()) $fail('install() muss den app-eigenen Status demo_content_active setzen.');
if (($config->values[Application::APP_ID]['demo_content_active'] ?? null) !== true) $fail('Status muss in der AppConfig der eigenen App liegen.');
$demoRows = $store->listForUids(['flz-demo-kapazitaet-1']);
if (count($demoRows) < 2) $fail('install() muss mindestens zwei synthetische Demo-Kapazitäten anlegen: ' . json_encode($result));
foreach ($demoRows as $row) {
    if ((string)$row['assistant_uid'] !== 'flz-demo-kapazitaet-1') $fail('Demo-Kapazität darf nur dem Demokonto gehören.');
    if (!str_contains((string)($row['note'] ?? ''), 'Demo')) $fail('Demo-Notiz muss als solche gekennzeichnet sein.');
}
if (($result['accounts']['createdUsers'] ?? 0) !== 1) $fail('install() muss das Demokonto provisionieren.');
if (!isset($users->users['flz-demo-kapazitaet-1'])) $fail('Demokonto flz-demo-kapazitaet-1 fehlt.');
if ($groups->get('flz-demo-kapazitaet') !== null) $fail('Demo-Gruppe flz-demo-kapazitaet darf nicht automatisch angelegt werden.');

// Idempotenz: erneutes install() dupliziert keine Demo-Kapazitäten und legt kein zweites Konto an
$countBefore = count($store->listForUids(['flz-demo-kapazitaet-1']));
$result2 = $pack->install();
if (count($store->listForUids(['flz-demo-kapazitaet-1'])) !== $countBefore) $fail('Erneutes install() darf keine Demo-Kapazitäten duplizieren.');
if (($result2['accounts']['createdUsers'] ?? 0) !== 0 || ($result2['accounts']['reusedUsers'] ?? 0) !== 1) $fail('Erneutes install() muss das bestehende Demokonto wiederverwenden.');

// Cleanup: entfernt nur app-eigene Demo-Daten + registrierte Demokonten; Fremddaten bleiben
$cleanup = $pack->cleanup();
if (count($store->listForUids(['flz-demo-kapazitaet-1'])) !== 0) $fail('cleanup() muss alle Demo-Kapazitäten des Demokontos entfernen.');
if (($cleanup['deletedCapacities'] ?? null) < 2) $fail('cleanup() muss die Anzahl entfernter Demo-Kapazitäten melden.');
if (($cleanup['deletedUsers'] ?? 0) !== 1) $fail('cleanup() muss das Demokonto über die Suite-Registry entfernen.');
if ($users->get('flz-demo-kapazitaet-1') !== null) $fail('Demokonto muss nach cleanup() gelöscht sein.');
if ($pack->isActive()) $fail('cleanup() muss den app-eigenen Status zurücksetzen.');
if (count($store->listForUids(['echte-assistenz'])) !== 1) $fail('Fremddaten dürfen durch cleanup() nicht berührt werden.');

// Cleanup ist idempotent
$cleanup2 = $pack->cleanup();
if (($cleanup2['deletedCapacities'] ?? 1) !== 0) $fail('Erneutes cleanup() muss idempotent sein (keine Demo-Kapazitäten mehr vorhanden).');
if (($cleanup2['deletedUsers'] ?? 1) !== 0) $fail('Erneutes cleanup() darf kein bereits entferntes Demokonto erneut löschen.');
if (count($store->listForUids(['echte-assistenz'])) !== 1) $fail('Fremddaten müssen auch beim erneuten cleanup() erhalten bleiben.');

// setActive berührt ausschließlich den app-eigenen AppConfig-Status
$pack->setActive(true);
if (!$pack->isActive() || ($config->values[Application::APP_ID]['demo_content_active'] ?? null) !== true) $fail('setActive(true) muss den eigenen Status setzen.');
$pack->setActive(false);
if ($pack->isActive()) $fail('setActive(false) muss den eigenen Status zurücksetzen.');

echo "KapazitaetDemoPackTest: OK\n";
}
