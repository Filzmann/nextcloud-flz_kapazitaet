<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Permission;

use OCA\FlzKapazitaet\Service\AccessService;
use OCA\FlzKapazitaet\Service\RetentionSettingsService;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionCondition;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProvider;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderDescriptor;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderResult;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionRule;

final class KapazitaetPermissionProvider implements PermissionProvider
{
    public function __construct(private AccessService $access)
    {
    }

    public function descriptor(): PermissionProviderDescriptor
    {
        return new PermissionProviderDescriptor('flz_kapazitaet', 'Kapazitätsmeldungen', '1.0', ['permissions']);
    }

    public function collect(): PermissionProviderResult
    {
        $own = PermissionCondition::all([
            PermissionCondition::authenticated(),
            PermissionCondition::self(),
        ]);
        $rules = [
            $this->rule('capacity.read-own', 'Eigene Kapazitäten lesen', 'own-capacity', $own),
            $this->rule('capacity.manage-own.write', 'Eigene Kapazitäten anlegen und ändern', 'own-capacity', $own),
            $this->rule('capacity.manage-own.delete', 'Eigene Kapazitäten löschen', 'own-capacity', $own),
            $this->rule('users.search-own', 'Eigene Nutzerkennung suchen', 'self', $own),
            $this->rule('settings.read', 'App-Einstellungen lesen', 'app-settings', PermissionCondition::nextcloudAdmin()),
            $this->rule('office-groups.manage', 'Bürogruppen konfigurieren', 'office-groups', PermissionCondition::nextcloudAdmin()),
            $this->rule('retention.manage', 'Aufbewahrung konfigurieren', 'retention', PermissionCondition::group(RetentionSettingsService::DPO_GROUP)),
        ];
        $groups = array_map(
            static fn(string $id): PermissionCondition => PermissionCondition::group($id),
            $this->access->officeGroups(),
        );
        if ($groups !== [])
        {
            $office = PermissionCondition::any($groups);
            $rules[] = $this->rule('capacity.read-all', 'Alle Kapazitäten lesen', 'all-capacities', $office);
            $rules[] = $this->rule('capacity.manage-all.write', 'Kapazitäten für bestehende Nutzer anlegen und ändern', 'all-capacities', $office);
            $rules[] = $this->rule('users.search-all', 'Bestehende Nutzer suchen', 'all-users', $office);
        }
        $deleteGroups = array_map(
            static fn(string $id): PermissionCondition => PermissionCondition::group($id),
            $this->access->officeDeleteGroups(),
        );
        if ($deleteGroups !== [])
        {
            $rules[] = $this->rule('capacity.manage-all.delete', 'Kapazitäten für bestehende Nutzer löschen', 'all-capacities', PermissionCondition::any($deleteGroups));
        }
        return new PermissionProviderResult($rules);
    }

    private function rule(string $permission, string $label, string $scope, PermissionCondition $condition): PermissionRule
    {
        return new PermissionRule(
            'Kapazitätsmeldungen',
            $label,
            'Native Nextcloud-Gruppen und Eigentum; Administration gewährt keinen fachlichen Vollzugriff.',
            $permission,
            $label,
            'allow',
            $scope,
            $condition,
            'flz_kapazitaet:AccessService/RetentionSettingsService',
            'high',
        );
    }
}
