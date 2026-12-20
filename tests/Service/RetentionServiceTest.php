<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IUser::class)) { interface IUser { public function getUID(): string; public function getDisplayName(): string; } }
    if (!interface_exists(IUserSession::class)) { interface IUserSession { public function getUser(): ?IUser; } }
    if (!interface_exists(IGroupManager::class)) { interface IGroupManager { /** @return list<string> */ public function getUserGroupIds(IUser $user): array; } }
    if (!interface_exists(IAppConfig::class)) { interface IAppConfig { public function getValueString(string $app, string $key, string $default = ''): string; public function getValueInt(string $app, string $key, int $default = 0): int; public function setValueInt(string $app, string $key, int $value): void; } }
    if (!interface_exists(IConfig::class)) { interface IConfig { public function getSystemValueString(string $key, string $default = ''): string; } }
}

namespace {

use OCA\FlzKapazitaet\Service\RetentionService;
use OCA\FlzKapazitaet\Service\RetentionSettingsService;
use OCA\FlzKapazitaet\Tests\Support\InMemoryCapacityStore;

$fail = static function (string $message): void { throw new RuntimeException($message); };

$mkUser = static fn(string $uid): OCP\IUser => new class($uid) implements OCP\IUser {
    public function __construct(private string $uid) {}
    public function getUID(): string { return $this->uid; }
    public function getDisplayName(): string { return $this->uid; }
};
$config = new class implements OCP\IAppConfig {
    public array $ints = [];
    public function getValueString(string $app, string $key, string $default = ''): string { return $default; }
    public function getValueInt(string $app, string $key, int $default = 0): int { return $this->ints[$key] ?? $default; }
    public function setValueInt(string $app, string $key, int $value): void { $this->ints[$key] = $value; }
};
$systemConfig = new class implements OCP\IConfig {
    public function getSystemValueString(string $key, string $default = ''): string { return $key === 'timezone' ? 'Europe/Berlin' : $default; }
};
$session = new class implements OCP\IUserSession { public function getUser(): ?OCP\IUser { return null; } };
$groups = new class implements OCP\IGroupManager { public function getUserGroupIds(OCP\IUser $user): array { return []; } };
$settings = new RetentionSettingsService($config, $groups, $session);
$store = new InMemoryCapacityStore();
$mkRow = static fn(string $day): array => ['assistant_uid' => 'alice', 'day' => new DateTimeImmutable($day), 'restriction' => '', 'note' => null, 'created_by' => 'office1', 'created_at' => new DateTimeImmutable(), 'updated_at' => new DateTimeImmutable()];
$store->insert($mkRow('2026-10-01'));
$store->insert($mkRow('2026-10-26'));
$store->insert($mkRow('2026-10-27'));
$store->insert($mkRow('2026-11-26'));
$config->ints['retention_days'] = 30; // Szenario konfiguriert 30 Tage (nicht Default) explizit
$service = new RetentionService($settings, $store, $systemConfig);

// Stichtag 26.11.2026, konfigurierte Frist 30 Tage -> cutoff 27.10.2026: day < cutoff wird gelöscht
$deleted = $service->deleteExpired(new DateTimeImmutable('2026-11-26 12:00:00', new DateTimeZone('Europe/Berlin')));
if ($deleted !== 2) $fail('Es müssen genau 2 Kapazitäten (01.10. und 26.10.) gelöscht werden, got ' . $deleted);
$remaining = array_map(static fn(array $r): string => $r['day']->format('Y-m-d'), $store->listAll());
sort($remaining);
if ($remaining !== ['2026-10-27', '2026-11-26']) $fail('Verbleibende Tage falsch: ' . json_encode($remaining));

// Konfigurierte Frist 1 Tag: cutoff 25.11. -> nur 26.11. bleibt
$config->ints['retention_days'] = 1;
$deleted = $service->deleteExpired(new DateTimeImmutable('2026-11-26 12:00:00', new DateTimeZone('Europe/Berlin')));
if ($deleted !== 1 || $store->listAll() !== [$store->listAll()[0]] || count($store->listAll()) !== 1) $fail('Frist 1 Tag falsch: ' . $deleted . ' / ' . count($store->listAll()));

// UTC-Stichtag wird in Instanz-Zeitzone umgerechnet: 26.11. 01:00 Berlin = 25.11. 23:00 UTC -> Stichtag 25.11.
$config->ints['retention_days'] = 30;
$store2 = new InMemoryCapacityStore();
$store2->insert($mkRow('2026-10-26'));
$store2->insert($mkRow('2026-10-27'));
$service2 = new RetentionService($settings, $store2, $systemConfig);
$deleted = $service2->deleteExpired(new DateTimeImmutable('2026-11-26T01:00:00+01:00'));
if ($deleted !== 1) $fail('Zeitzonen-Stichtag falsch: ' . $deleted . ' (erwartet 1, da 26.10. < 27.10. Stichtag in Berlin)');

echo "RetentionServiceTest: OK\n";
}
