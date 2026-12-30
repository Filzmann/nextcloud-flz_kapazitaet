<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IUser::class)) { interface IUser { public function getUID(): string; public function getDisplayName(): string; } }
    if (!interface_exists(IUserSession::class)) { interface IUserSession { public function getUser(): ?IUser; } }
    if (!interface_exists(IGroupManager::class)) { interface IGroupManager { /** @return list<string> */ public function getUserGroupIds(IUser $user): array; public function groupExists(string $gid): bool; } }
    if (!interface_exists(IAppConfig::class)) { interface IAppConfig { public function getValueString(string $app, string $key, string $default = ''): string; public function setValueString(string $app, string $key, string $value): void; public function getValueInt(string $app, string $key, int $default = 0): int; public function setValueInt(string $app, string $key, int $value): void; } }
}

namespace {

use OCA\FlzKapazitaet\Service\AccessService;

$fail = static function (string $message): void { throw new RuntimeException($message); };

$mkUser = static fn(string $uid): OCP\IUser => new class($uid) implements OCP\IUser {
    public function __construct(private string $uid) {}
    public function getUID(): string { return $this->uid; }
    public function getDisplayName(): string { return $this->uid; }
};
$config = new class implements OCP\IAppConfig {
    public array $strings = [];
    public array $ints = [];
    public function getValueString(string $app, string $key, string $default = ''): string { return $this->strings[$key] ?? $default; }
    public function setValueString(string $app, string $key, string $value): void { $this->strings[$key] = $value; }
    public function getValueInt(string $app, string $key, int $default = 0): int { return $this->ints[$key] ?? $default; }
    public function setValueInt(string $app, string $key, int $value): void { $this->ints[$key] = $value; }
};
$sessionFor = static fn(string $uid) => new class($uid) implements OCP\IUserSession {
    public function __construct(private string $uid) {}
    public function getUser(): ?OCP\IUser { return new class($this->uid) implements OCP\IUser { public function __construct(private string $uid) {} public function getUID(): string { return $this->uid; } public function getDisplayName(): string { return $this->uid; } }; }
};
$groupsFor = static fn(array $g, array $existing = ['buero', 'buero2', 'admin']) => new class($g, $existing) implements OCP\IGroupManager {
    public function __construct(private array $g, private array $existing) {}
    public function getUserGroupIds(OCP\IUser $user): array { return $this->g; }
    public function groupExists(string $gid): bool { return in_array($gid, $this->existing, true); }
};

$previewL10n = new \OCA\FlzKapazitaet\Tests\Support\FakeL10N();
$previewGroups = new class implements \OCP\IGroupManager
{
    public function getUserGroupIds(\OCP\IUser $user): array
    {
        return $user->getUID() === 'office' ? ['EB'] : [];
    }
    public function groupExists(string $gid): bool
    {
        return true;
    }
};
$previewAccess = new AccessService($sessionFor('office'), $previewGroups, $config);
$preview = new \OCA\FlzKapazitaet\Service\SuiteViewProvider($previewAccess, $previewL10n);
$own = $sessionFor('self')->getUser();
$office = $sessionFor('office')->getUser();
if (!$preview($own, true)['visible'] || $preview($own, false)['sections'] !== []
    || in_array('Assistenz suchen …', $preview($own, true)['sections'][0]['controls'], true)
    || !in_array('Assistenz suchen …', $preview($office, true)['sections'][0]['controls'], true)
    || $previewAccess->currentUid() !== 'office')
{
    $fail('Nur das Bürokonto darf fremde Assistenzen auswählen.');
}


// Normalisierung: trim, Dedup, Leer-Elemente weg
$access = new AccessService($sessionFor('office1'), $groupsFor(['buero']), $config);
$config->strings['office_groups'] = ' buero , buero2 ,,buero ';
if ($access->officeGroups() !== ['buero', 'buero2']) $fail('officeGroups muss trimmen/deduplizieren: ' . json_encode($access->officeGroups()));

// saveOfficeGroups: nur existierende Gruppen, normalisiert; leer löscht
$access = new AccessService($sessionFor('office1'), $groupsFor(['admin']), $config);
$saved = $access->saveOfficeGroups('buero2, buero');
if ($saved !== ['buero2', 'buero'] || $config->strings['office_groups'] !== 'buero2,buero') $fail('saveOfficeGroups normalisiert falsch: ' . json_encode($saved));
if ($access->saveOfficeGroups('') !== [] || $config->strings['office_groups'] !== '') $fail('Leer debe clearing.');
try { $access->saveOfficeGroups('buero,ghost'); $fail('Unbekannte Gruppe muss abgelehnt werden.'); } catch (InvalidArgumentException) {}
if (($config->strings['office_groups'] ?? null) === 'buero,ghost') $fail('Abgelehnter Wert darf nicht gespeichert werden.');

// isAdmin nur über native admin-Gruppe
if (!(new AccessService($sessionFor('a'), $groupsFor(['admin']), $config))->isAdmin()) $fail('admin-Gruppe muss isAdmin=true liefern.');
if ((new AccessService($sessionFor('b'), $groupsFor(['buero']), $config))->isAdmin()) $fail('Nicht-admin darf nicht isAdmin sein.');

// isOffice: nur wenn konfigurierte Gruppe Mitglied
$config->strings['office_groups'] = 'buero';
if (!(new AccessService($sessionFor('o'), $groupsFor(['buero']), $config))->isOffice()) $fail('Büro-Mitglied muss isOffice=true.');
if ((new AccessService($sessionFor('x'), $groupsFor(['other']), $config))->isOffice()) $fail('Fremdes Mitglied darf nicht isOffice sein.');
$config->strings['office_groups'] = '';
if ((new AccessService($sessionFor('o'), $groupsFor(['buero']), $config))->isOffice()) $fail('Ohne konfigurierte Gruppe darf niemand Büro sein (deny by default).');

// Default-Büro-Gruppen: ohne gespeicherte Konfiguration greifen die Organisations-Rollen office (Buero) + eb (EB) aus der flz_organization-Definition
$freshConfig = new class implements OCP\IAppConfig {
    public array $strings = [];
    public array $ints = [];
    public function getValueString(string $app, string $key, string $default = ''): string { return $this->strings[$key] ?? $default; }
    public function setValueString(string $app, string $key, string $value): void { $this->strings[$key] = $value; }
    public function getValueInt(string $app, string $key, int $default = 0): int { return $this->ints[$key] ?? $default; }
    public function setValueInt(string $app, string $key, int $value): void { $this->ints[$key] = $value; }
};
$defaultAccess = new AccessService($sessionFor('o'), $groupsFor(['EB']), $freshConfig);
if ($defaultAccess->officeGroups() !== ['Buero', 'EB']) $fail('Default office_groups falsch: ' . json_encode($defaultAccess->officeGroups()));
if ($defaultAccess->defaultOfficeGroups() !== ['Buero', 'EB']) $fail('defaultOfficeGroups falsch.');
if (!$defaultAccess->isOffice()) $fail('Mitglied der Default-Gruppe EB muss per default isOffice=true.');
if (!(new AccessService($sessionFor('o'), $groupsFor(['Buero']), $freshConfig))->isOffice()) $fail('Mitglied der Default-Gruppe Buero muss per default isOffice=true.');
if ((new AccessService($sessionFor('x'), $groupsFor(['other']), $freshConfig))->isOffice()) $fail('Fremdes Mitglied darf auch mit Default nicht isOffice sein.');
// Explizites Leeren schaltet die Default-Gruppen ab (deny by default bleibt erhalten)
$defaultAccess->saveOfficeGroups('');
if ($defaultAccess->officeGroups() !== [] || $defaultAccess->isOffice()) $fail('Explizit geleerte Konfiguration darf nicht auf den Default zurückfallen.');

// Löschgruppen erben ohne Konfiguration die Büro-Gruppen
$freshDeleteConfig = new class implements OCP\IAppConfig {
    public array $strings = [];
    public array $ints = [];
    public function getValueString(string $app, string $key, string $default = ''): string { return $this->strings[$key] ?? $default; }
    public function setValueString(string $app, string $key, string $value): void { $this->strings[$key] = $value; }
    public function getValueInt(string $app, string $key, int $default = 0): int { return $this->ints[$key] ?? $default; }
    public function setValueInt(string $app, string $key, int $value): void { $this->ints[$key] = $value; }
};
$freshDeleteConfig->strings['office_groups'] = 'buero';
$deleteAccess = new AccessService($sessionFor('o'), $groupsFor(['buero'], ['buero', 'buero2']), $freshDeleteConfig);
if ($deleteAccess->officeDeleteGroups() !== ['buero']) $fail('office_delete_groups muss ohne Konfiguration die Büro-Gruppen erben.');
if (!$deleteAccess->isOfficeDeleteFor($mkUser('o'))) $fail('Büro-Mitglied muss per Default auch löschen dürfen.');
if (!$deleteAccess->canDelete('fremd')) $fail('Büro-Mitglied muss fremde Kapazitäten löschen dürfen.');
$ownAccess = new AccessService($sessionFor('alice'), $groupsFor([], ['buero']), $freshDeleteConfig);
if (!$ownAccess->canDelete('alice')) $fail('Eigene Kapazität muss immer löschbar sein.');
if ($ownAccess->canDelete('fremd')) $fail('Ohne Büro-Löschgruppe darf niemand Fremdes löschen.');
// Explizit geleerte Löschgruppen schalten Fremd-Löschen ab, Schreiben bleibt bestehen
$deleteAccess->saveOfficeDeleteGroups('');
if ($deleteAccess->officeDeleteGroups() !== [] || $deleteAccess->isOfficeDeleteFor($mkUser('o'))) $fail('Explizit geleerte Löschgruppen dürfen nicht auf Büro-Gruppen zurückfallen.');
if ($deleteAccess->canDelete('fremd')) $fail('Explizit geleerte Löschgruppen müssen Fremd-Löschen sperren.');
if (!$deleteAccess->canDelete('o') || !$deleteAccess->isOffice()) $fail('Eigene Kapazität und Büro-Schreibrecht bleiben von der Lösch-Konfiguration unberührt.');

echo "AccessServiceTest: OK\n";
}
