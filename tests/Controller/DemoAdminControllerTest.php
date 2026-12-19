<?php

declare(strict_types=1);

namespace OCP\AppFramework {
    if (!class_exists(App::class)) {
        class App {
            public function __construct(string $appName, array $urlParams = []) {}
        }
    }
    if (!class_exists(Controller::class)) {
        class Controller {
            public function __construct(protected string $appName, protected \OCP\IRequest $request) {}
        }
    }
}

namespace OCP\AppFramework\Bootstrap {
    if (!interface_exists(IBootstrap::class)) { interface IBootstrap {} }
}

namespace OCP\AppFramework {
    if (!class_exists(Http::class)) {
        class Http {
            public const STATUS_BAD_REQUEST = 400;
            public const STATUS_FORBIDDEN = 403;
            public const STATUS_INTERNAL_SERVER_ERROR = 500;
        }
    }
}

namespace OCP\AppFramework\Http {
    if (!class_exists(JSONResponse::class)) {
        class JSONResponse {
            public function __construct(private array $data = [], private int $status = 200) {}
            public function getStatus(): int { return $this->status; }
            public function getData(): array { return $this->data; }
        }
    }
}

namespace OCP {
    if (!interface_exists(IRequest::class)) { interface IRequest {} }
    if (!interface_exists(IUser::class)) { interface IUser { public function getUID(): string; } }
    if (!interface_exists(IUserSession::class)) { interface IUserSession { public function getUser(): ?IUser; } }
    if (!interface_exists(IGroupManager::class)) { interface IGroupManager { public function isAdmin(string $uid): bool; } }
    if (!interface_exists(IL10N::class)) { interface IL10N { public function t(string $text, array $parameters = []): string; } }
}

namespace Psr\Log {
    if (!interface_exists(LoggerInterface::class)) {
        interface LoggerInterface {
            public function error(string $message, array $context = []): void;
            public function warning(string $message, array $context = []): void;
        }
    }
}

namespace {

use OCA\FlzKapazitaet\Controller\DemoAdminController;
use OCA\FlzKapazitaet\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCP\AppFramework\Http;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

$fail = static function (string $message): void { throw new RuntimeException($message); };

final class KapDemoPack implements DemoContentPackInterface {
    public int $installCalls = 0;
    public int $cleanupCalls = 0;
    public bool $throwOnInstall = false;
    public function packId(): string { return 'flz_kapazitaet-demo'; }
    public function install(): array {
        $this->installCalls++;
        if ($this->throwOnInstall) throw new RuntimeException('synthetic-secret darf nicht in die Antwort gelangen');
        return ['accounts' => ['createdUsers' => 1, 'reusedUsers' => 0, 'createdGroups' => 1], 'capacities' => [11, 12, 13], 'created' => 3];
    }
    public function cleanup(): array {
        $this->cleanupCalls++;
        return ['deletedCapacities' => 3, 'deletedUsers' => 1, 'deletedGroups' => 1, 'keptGroups' => []];
    }
    public function isActive(): bool { return $this->installCalls > $this->cleanupCalls; }
    public function setActive(bool $active): void {}
}

final class KapDemoUser implements IUser {
    public function getUID(): string { return 'admin-test'; }
}

final class KapDemoSession implements IUserSession {
    public function __construct(private bool $loggedIn) {}
    public function getUser(): ?IUser { return $this->loggedIn ? new KapDemoUser() : null; }
}

final class KapDemoGroups implements IGroupManager {
    public bool $admin = true;
    public function isAdmin(string $uid): bool { return $this->admin && $uid === 'admin-test'; }
}

final class KapDemoLogger implements LoggerInterface {
    /** @var list<array<string, mixed>> */
    public array $errors = [];
    public function error(string $message, array $context = []): void { $this->errors[] = ['message' => $message, 'context' => $context]; }
    public function warning(string $message, array $context = []): void {}
}

$request = new class implements IRequest {};
$groups = new KapDemoGroups();
$logger = new KapDemoLogger();
$pack = new KapDemoPack();
$controller = new DemoAdminController($request, new KapDemoSession(true), $groups, $pack, $logger);

// 400: unbestätigt, keine Mutation
$unconfirmed = $controller->install(false);
if ($unconfirmed->getStatus() !== Http::STATUS_BAD_REQUEST) $fail('Unbestätigte Installation muss HTTP 400 liefern.');
if ($pack->installCalls !== 0) $fail('Unbestätigte Installation darf den Pack nicht ausführen.');

// manipulierte Bestätigungen dürfen nicht durchgehen
foreach (['true', '1', 1, null, 'yes'] as $manipulated) {
    $response = $controller->install($manipulated);
    if ($response->getStatus() !== Http::STATUS_BAD_REQUEST) $fail('Nur das JSON-Boolean true darf bestätigen.');
    if ($pack->installCalls !== 0) $fail('Manipulierte Bestätigung darf den Pack nicht ausführen.');
}

// 200: bestätigt
$confirmed = $controller->install(true);
if ($confirmed->getStatus() !== 200) $fail('Bestätigte Installation muss HTTP 200 liefern.');
if ($pack->installCalls !== 1) $fail('Pack muss genau einmal installiert werden.');
if (($confirmed->getData()['result']['capacities'] ?? null) !== [11, 12, 13]) $fail('Antwort muss das fachliche Ergebnis des Packs liefern.');

// 403: Nicht-Admin, keine Mutation (auch nicht bei cleanup)
$groups->admin = false;
if ($controller->install(true)->getStatus() !== Http::STATUS_FORBIDDEN) $fail('Nicht-Admin-Install muss HTTP 403 liefern.');
if ($pack->installCalls !== 1) $fail('Nicht-Admin-Install darf ohne Mutation abgelehnt werden.');
if ($controller->cleanup(true)->getStatus() !== Http::STATUS_FORBIDDEN) $fail('Nicht-Admin-Cleanup muss HTTP 403 liefern.');
if ($pack->cleanupCalls !== 0) $fail('Nicht-Admin-Cleanup darf ohne Mutation abgelehnt werden.');

// 403: nicht eingeloggt
$controllerNoLogin = new DemoAdminController($request, new KapDemoSession(false), $groups, $pack, $logger);
if ($controllerNoLogin->install(true)->getStatus() !== Http::STATUS_FORBIDDEN) $fail('Nicht eingeloggter Aufruf muss HTTP 403 liefern.');
if ($pack->installCalls !== 1) $fail('Nicht eingeloggter Aufruf darf keine Mutation auslösen.');

// 200 cleanup für Admin; 400 unbestätigt
$groups->admin = true;
$cleanup = $controller->cleanup(true);
if ($cleanup->getStatus() !== 200) $fail('Bestätigtes Cleanup muss HTTP 200 liefern.');
if ($pack->cleanupCalls !== 1) $fail('Pack muss genau einmal bereinigt werden.');
if (($cleanup->getData()['result']['deletedCapacities'] ?? null) !== 3) $fail('Cleanup-Antwort muss das fachliche Ergebnis liefern.');
if ($controller->cleanup(false)->getStatus() !== Http::STATUS_BAD_REQUEST) $fail('Unbestätigtes Cleanup muss HTTP 400 liefern.');
if ($pack->cleanupCalls !== 1) $fail('Unbestätigtes Cleanup darf den Pack nicht ausführen.');

// 500 ohne technische Details in der Antwort, nur im Log
$pack->throwOnInstall = true;
$failed = $controller->install(true);
if ($failed->getStatus() !== Http::STATUS_INTERNAL_SERVER_ERROR) $fail('Fehler muss HTTP 500 liefern.');
if (str_contains(json_encode($failed->getData()), 'synthetic-secret')) $fail('Interne Fehlerdetails dürfen nicht in die API-Antwort gelangen.');
if (count($logger->errors) !== 1) $fail('Der Fehler muss serverseitig protokolliert werden.');

echo "DemoAdminControllerTest: OK\n";
}
