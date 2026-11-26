<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IUser::class)) { interface IUser { public function getUID(); public function getDisplayName(); } }
    if (!interface_exists(IUserManager::class)) { interface IUserManager { public function userExists(string $uid): bool; public function get(string $uid): ?IUser; /** @param list<IUser> */ public function search(string $pattern, ?int $limit = null, ?int $offset = null): array; } }
    if (!interface_exists(IUserSession::class)) { interface IUserSession { public function getUser(): ?IUser; } }
    if (!interface_exists(IGroupManager::class)) { interface IGroupManager { /** @return list<string> */ public function getUserGroupIds(IUser $user): array; } }
    if (!interface_exists(IAppConfig::class)) { interface IAppConfig { public function getValueString(string $app, string $key, string $default = ''): string; } }
}

namespace {

use OCA\FlzKapazitaet\Service\AccessService;
use OCA\FlzKapazitaet\Service\UserSearchService;

$fail = static function (string $message): void { throw new RuntimeException($message); };

$mkUser = static fn(string $uid, string $name): OCP\IUser => new class($uid, $name) implements OCP\IUser {
    public function __construct(private string $uid, private string $name) {}
    public function getUID(): string { return $this->uid; }
    public function getDisplayName(): string { return $this->name; }
};
$mkManager = static function (array $users): OCP\IUserManager {
    return new class($users) implements OCP\IUserManager {
        public function __construct(private array $users) {}
        public function userExists(string $uid): bool { return isset($this->users[$uid]); }
        public function get(string $uid): ?OCP\IUser { return $this->users[$uid] ?? null; }
        public function search(string $pattern, ?int $limit = null, ?int $offset = null): array {
            $needle = strtolower($pattern);
            $hits = [];
            foreach ($this->users as $uid => $user) if (str_contains(strtolower($uid . ' ' . $user->getDisplayName()), $needle)) $hits[] = $user;
            return array_slice($hits, $offset ?? 0, $limit);
        }
    };
};
$users = ['alice' => $mkUser('alice', 'Alice A'), 'bob' => $mkUser('bob', 'Bob B'), 'office1' => $mkUser('office1', 'Office One'), 'carl' => $mkUser('carl', 'Carl C')];
$manager = $mkManager($users);
$sessionFor = static fn(?string $uid) => new class($uid, $users) implements OCP\IUserSession {
    public function __construct(private ?string $uid, private array $users) {}
    public function getUser(): ?OCP\IUser { return $this->uid === null ? null : ($this->users[$this->uid] ?? null); }
};
$groupsFor = static fn(array $groupIds) => new class($groupIds) implements OCP\IGroupManager {
    public function __construct(private array $groupIds) {}
    public function getUserGroupIds(OCP\IUser $user): array { return $this->groupIds; }
};
$configWith = static fn(string $officeGroups) => new class($officeGroups) implements OCP\IAppConfig {
    public function __construct(private string $officeGroups) {}
    public function getValueString(string $app, string $key, string $default = ''): string { return $key === 'office_groups' ? $this->officeGroups : $default; }
};

// Büro darf suchen und sieht Treffer nach Name und UID; Rückgabe: users + truncated
$access = new AccessService($sessionFor('office1'), $groupsFor(['buero']), $configWith('buero'));
$search = new UserSearchService($access, $manager);
$hits = $search->search('ali');
if ($hits['users'] !== [['uid' => 'alice', 'name' => 'Alice A']] || $hits['truncated'] !== false) $fail('Büro-Suche nach Name: ' . json_encode($hits));
$hits = $search->search('BO'); // UID-Treffer (case-insensitive)
if (count($hits['users']) !== 1 || $hits['users'][0]['uid'] !== 'bob') $fail('Büro-Suche nach UID: ' . json_encode($hits));
if ($search->search('')['users'] !== []) $fail('Leere Suche muss leer liefern.');
if ($search->search('   ')['users'] !== []) $fail('Whitespace-only muss leer liefern.');

// Nicht-Büro sieht nur sich selbst
$access = new AccessService($sessionFor('alice'), $groupsFor([]), $configWith('buero'));
$search = new UserSearchService($access, $manager);
$hits = $search->search('a');
foreach ($hits['users'] as $hit) if ($hit['uid'] !== 'alice') $fail('Nicht-Büro darf keine fremden Nutzer sehen: ' . json_encode($hit));
if ($search->search('bob')['users'] !== []) $fail('Nicht-Büro darf fremde UIDs nicht finden.');
$hits = $search->search('alice');
if (count($hits['users']) !== 1 || $hits['users'][0]['uid'] !== 'alice' || $hits['truncated'] !== false) $fail('Nicht-Büro findet sich selbst: ' . json_encode($hits));

// Limit wird hart bei 20 gedeckelt, truncated signalisiert weitere Treffer (LIMIT+1 wird geholt)
$many = [];
for ($i = 0; $i < 30; $i++) { $uid = 'user' . str_pad((string)$i, 2, '0', STR_PAD_LEFT); $many[$uid] = $mkUser($uid, 'User ' . $i); }
$access = new AccessService($sessionFor('office1'), $groupsFor(['buero']), $configWith('buero'));
$hits = (new UserSearchService($access, $mkManager($many)))->search('user');
if (count($hits['users']) !== 20 || $hits['truncated'] !== true) $fail('30 Treffer: 20 geliefert + truncated=true, got: ' . json_encode([count($hits['users']), $hits['truncated']]));
// Genau 20 Treffer -> nicht truncated
$exact = [];
for ($i = 0; $i < 20; $i++) { $uid = 'user' . str_pad((string)$i, 2, '0', STR_PAD_LEFT); $exact[$uid] = $mkUser($uid, 'User ' . $i); }
$hits = (new UserSearchService($access, $mkManager($exact)))->search('user');
if (count($hits['users']) !== 20 || $hits['truncated'] !== false) $fail('Genau 20 Treffer: truncated=false, got: ' . json_encode([count($hits['users']), $hits['truncated']]));
// 21 Treffer -> 20 geliefert + truncated=true
$exact21 = $exact;
$exact21['user20'] = $mkUser('user20', 'User 20');
$hits = (new UserSearchService($access, $mkManager($exact21)))->search('user');
if (count($hits['users']) !== 20 || $hits['truncated'] !== true) $fail('21 Treffer: 20 geliefert + truncated=true, got: ' . json_encode([count($hits['users']), $hits['truncated']]));

echo "UserSearchServiceTest: OK\n";
}
