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

use OCA\FlzDataProtection\PublicApi\V1\RetentionPreviewRequest;
use OCA\FlzKapazitaet\Service\RetentionService;
use OCA\FlzKapazitaet\Service\RetentionSettingsService;
use OCA\FlzKapazitaet\Privacy\KapazitaetRetentionProvider;
use OCA\FlzKapazitaet\Tests\Support\InMemoryCapacityStore;

$fail = static function (string $message): void { throw new RuntimeException($message); };

$store = new InMemoryCapacityStore();
$mkRow = static fn(int $id, string $day): array => ['id' => $id, 'assistant_uid' => 'alice', 'day' => new DateTimeImmutable($day), 'restriction' => '', 'note' => null, 'created_by' => 'office1', 'created_at' => new DateTimeImmutable(), 'updated_at' => new DateTimeImmutable()];
$store->insert($mkRow(1, '2026-10-01'));
$store->insert($mkRow(2, '2026-11-26'));
$config = new class implements OCP\IAppConfig {
    public function getValueString(string $app, string $key, string $default = ''): string { return $default; }
    public function getValueInt(string $app, string $key, int $default = 0): int { return 30; }
    public function setValueInt(string $app, string $key, int $value): void {}
};
$systemConfig = new class implements OCP\IConfig {
    public function getSystemValueString(string $key, string $default = ''): string { return $key === 'timezone' ? 'Europe/Berlin' : $default; }
};
$session = new class implements OCP\IUserSession { public function getUser(): ?OCP\IUser { return null; } };
$groups = new class implements OCP\IGroupManager { public function getUserGroupIds(OCP\IUser $user): array { return []; } };
$settings = new RetentionSettingsService($config, $groups, $session);
$retention = new RetentionService($settings, $store, $systemConfig);
$provider = new KapazitaetRetentionProvider($store, $settings, $retention);
$descriptor = $provider->descriptor();
if ($descriptor->appId() !== 'flz_kapazitaet') $fail('Retention-Descriptor falsch.');
$policies = $provider->policies();
if (count($policies) !== 1 || $policies[0]->policyId() !== 'capacity_report_retention' || $policies[0]->durationDays() !== 30) $fail('Policy falsch: ' . json_encode($policies));
// Preview zum Stichtag 26.11.2026: nur die abgelaufene Kapazität (01.10. + 30d = 31.10. <= 26.11.)
$page = $provider->preview(new RetentionPreviewRequest('capacity_report_retention', '2026-11-26T12:00:00+01:00', 100));
if ($page->status() !== 'complete') $fail('Preview-Status: ' . $page->status());
$items = $page->candidates();
if (count($items) !== 1 || $items[0]->toArray()["reference"] !== "capacity:1") $fail('Preview muss genau capacity:1 liefern: ' . json_encode(array_map(static fn($i) => $i->toArray()["reference"], $items)));
// Unbekannte Policy wird abgelehnt
try { $provider->preview(new RetentionPreviewRequest('other_policy', '2026-11-26T12:00:00+01:00', 100)); $fail('Unbekannte Policy muss abgelehnt werden.'); } catch (InvalidArgumentException) {}

echo "RetentionProviderContractTest: OK\n";
}
