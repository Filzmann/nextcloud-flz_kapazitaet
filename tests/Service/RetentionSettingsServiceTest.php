<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IUser::class)) { interface IUser { public function getUID(): string; public function getDisplayName(): string; } }
    if (!interface_exists(IUserSession::class)) { interface IUserSession { public function getUser(): ?IUser; } }
    if (!interface_exists(IGroupManager::class)) { interface IGroupManager { /** @return list<string> */ public function getUserGroupIds(IUser $user): array; } }
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueString(string $app, string $key, string $default = ''): string;
            public function getValueInt(string $app, string $key, int $default = 0): int;
            public function setValueInt(string $app, string $key, int $value): void;
        }
    }
}

namespace {

use OCA\FlzKapazitaet\Service\RetentionSettingsService;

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
$sessionFor = static fn(string $uid) => new class($uid) implements OCP\IUserSession {
    public function __construct(private string $uid) {}
    public function getUser(): ?OCP\IUser { return new class($this->uid) implements OCP\IUser { public function __construct(private string $uid) {} public function getUID(): string { return $this->uid; } public function getDisplayName(): string { return $this->uid; } }; }
};
$groupsFor = static fn(array $g) => new class($g) implements OCP\IGroupManager {
    public function __construct(private array $g) {}
    public function getUserGroupIds(OCP\IUser $user): array { return $this->g; }
};

// Default 180 Tage, wenn nichts konfiguriert (vereinheitlicht 2026-12-19)
$service = new RetentionSettingsService($config, $groupsFor(['Datenschutzbeauftragte']), $sessionFor('dpo1'));
if ($service->days() !== 180) $fail('Default muss 180 Tage sein, got ' . $service->days());

// DSB darf speichern, Range 1..365
$service = new RetentionSettingsService($config, $groupsFor(['Datenschutzbeauftragte']), $sessionFor('dpo1'));
if ($service->save(90) !== 90 || $config->ints['retention_days'] !== 90) $fail('DSB-Speichern fehlgeschlagen.');
if ($service->days() !== 90) $fail('Gespeicherter Wert muss gelesen werden.');
foreach ([0, -5, 366, 1000] as $bad) {
    try { $service->save($bad); $fail("Wert $bad muss abgelehnt werden."); } catch (InvalidArgumentException) {}
}
// 1 und 365 sind erlaubt (ab "Tag vorbei" bis 365 Tage)
$service->save(1); if ($service->days() !== 1) $fail('Minimum 1 muss erlaubt sein.');
$service->save(365); if ($service->days() !== 365) $fail('Maximum 365 muss erlaubt sein.');

// Nicht-DSB darf nicht speichern
$service = new RetentionSettingsService($config, $groupsFor(['buero']), $sessionFor('office1'));
if ($service->isDpo()) $fail('Büro-Mitglied darf nicht DSB sein.');
try { $service->save(60); $fail('Nicht-DSB darf nicht speichern.'); } catch (DomainException) {}
if (($config->ints['retention_days'] ?? null) === 60) $fail('Abgelehnter Schreibvorgang darf nichts ändern.');

// Ungültige gespeicherte Werte werden auf den Default bzw. in Range gezwungen
$config->ints['retention_days'] = 9999;
if ($service->days() !== 365) $fail('Zu großer gespeicherter Wert muss auf 365 begrenzt werden, got ' . $service->days());
$config->ints['retention_days'] = 0;
if ($service->days() !== 1) $fail('Zu kleiner gespeicherter Wert muss auf 1 begrenzt werden, got ' . $service->days());

echo "RetentionSettingsServiceTest: OK\n";
}
