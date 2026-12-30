<?php

declare(strict_types=1);

namespace OCP {
    interface IUser { public function getUID(): string; }
    interface IUserSession { public function getUser(): ?IUser; }
    interface IGroupManager { public function getUserGroupIds(IUser $user): array; }
    interface IAppConfig { public function getValueString(string $app, string $key, string $default = ''): string; }
}

namespace OCP\EventDispatcher {
    class Event {}
    interface IEventListener { public function handle(Event $event): void; }
}

namespace {
    use OCA\FlzKapazitaet\Permission\KapazitaetPermissionProvider;
    use OCA\FlzKapazitaet\Permission\KapazitaetPermissionProviderListener;
    use OCA\FlzKapazitaet\Service\AccessService;
    use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionCondition;
    use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;

    $config = new class implements OCP\IAppConfig {
        public string $office = 'synthetic-office';
        public function getValueString(string $app, string $key, string $default = ''): string { return $this->office; }
    };
    $session = new class implements OCP\IUserSession { public function getUser(): ?OCP\IUser { return null; } };
    $groups = new class implements OCP\IGroupManager { public function getUserGroupIds(OCP\IUser $user): array { return []; } };
    $provider = new KapazitaetPermissionProvider(new AccessService($session, $groups, $config));
    $result = $provider->collect();
    if (!$result->complete() || $provider->descriptor()->appId() !== 'flz_kapazitaet') throw new RuntimeException('Vollständiger App-Provider erforderlich.');
    $rules = [];
    foreach ($result->rules() as $rule) $rules[$rule->permission()] = $rule;
    foreach (['capacity.read-own', 'capacity.manage-own.write', 'capacity.manage-own.delete', 'capacity.read-all', 'capacity.manage-all.write', 'capacity.manage-all.delete', 'users.search-all', 'users.search-own', 'office-groups.manage', 'settings.read', 'retention.manage'] as $permission) {
        if (!isset($rules[$permission])) throw new RuntimeException('Fehlendes Fachrecht: ' . $permission);
    }
    $allows = static function (PermissionCondition $condition, array $memberships, bool $self = false, bool $admin = false) use (&$allows): bool {
        return match ($condition->operator()) {
            'authenticated' => true,
            'self' => $self,
            'nextcloud-admin' => $admin,
            'group' => in_array($condition->groupId(), $memberships, true),
            'all' => !in_array(false, array_map(fn($child) => $allows($child, $memberships, $self, $admin), $condition->children()), true),
            'any' => in_array(true, array_map(fn($child) => $allows($child, $memberships, $self, $admin), $condition->children()), true),
            default => false,
        };
    };
    if (!$allows($rules['capacity.manage-own.write']->condition(), [], true)) throw new RuntimeException('Eigene Kapazität muss erlaubt sein.');
    if ($allows($rules['capacity.manage-own.write']->condition(), [], false, true)) throw new RuntimeException('Native Administration erteilt keinen Fachvollzugriff.');
    if (!$allows($rules['capacity.manage-all.write']->condition(), ['synthetic-office'])) throw new RuntimeException('Konfigurierte Bürogruppe muss gelten.');
    if ($allows($rules['capacity.manage-all.write']->condition(), [], false, true)) throw new RuntimeException('Fremdzugriff ohne Bürogruppe muss verweigert bleiben.');
    if ($allows($rules['capacity.manage-own.delete']->condition(), [], false, true)) throw new RuntimeException('Löschen eigener Kapazität: Native Administration erteilt keinen Fachvollzugriff.');
    if ($allows($rules['capacity.manage-all.delete']->condition(), [], false, true)) throw new RuntimeException('Löschen fremder Kapazität ohne Bürogruppe muss verweigert bleiben.');
    if (!$allows($rules['retention.manage']->condition(), ['Datenschutzbeauftragte'])) throw new RuntimeException('DSB muss Retention verwalten dürfen.');
    if ($allows($rules['retention.manage']->condition(), ['synthetic-office'])) throw new RuntimeException('Büro darf Retention nicht verwalten.');
    $config->office = '';
    foreach ($provider->collect()->rules() as $rule) {
        if (in_array($rule->permission(), ['capacity.read-all', 'capacity.manage-all.write', 'capacity.manage-all.delete', 'users.search-all'], true)) throw new RuntimeException('Leere Bürogruppen dürfen keine Freigabe erzeugen.');
    }
    $event = new RegisterPermissionProvidersEvent();
    (new KapazitaetPermissionProviderListener($provider))->handle($event);
    if (($event->providers()['flz_kapazitaet'] ?? null) !== $provider) throw new RuntimeException('Provider muss über öffentlichen Event registriert werden.');
    $application = file_get_contents(dirname(__DIR__, 2) . '/lib/AppInfo/Application.php');
    if (!str_contains($application, 'registerEventListener(RegisterPermissionProvidersEvent::class, KapazitaetPermissionProviderListener::class)')) throw new RuntimeException('Bootstrap-Registrierung fehlt.');
    echo "PermissionProviderContractTest: OK\n";
}
