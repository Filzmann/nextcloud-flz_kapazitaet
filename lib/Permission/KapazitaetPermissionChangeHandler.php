<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Permission;

use DomainException;
use OCA\FlzKapazitaet\Service\AccessService;
use OCA\FlzPermissionMatrix\PublicApi\V1\DetailedPermissionChangeHandler;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionChangeHandlerDescriptor;

/**
 * Schreib-Durchreichung für die Berechtigungsmatrix (right-change).
 *
 * Native Ablage: Bürogruppen als CSV in AppConfig (`office_groups` bzw.
 * `office_delete_groups`). grant/revoke schreibt ausschließlich diese native Liste
 * über AccessService::setGroupAssigned(). Self-/Admin-/DPO-Zeilen bleiben read-only;
 * base grant/revoke ohne Permission-Key ist nicht eindeutig und wird abgelehnt.
 */
final class KapazitaetPermissionChangeHandler implements DetailedPermissionChangeHandler
{
    private const WRITABLE_PERMISSIONS = [
        'capacity.read-all',
        'capacity.manage-all.write',
        'users.search-all',
        'capacity.manage-all.delete',
    ];

    public function __construct(
        private AccessService $access,
    ) {
    }

    public function descriptor(): PermissionChangeHandlerDescriptor
    {
        return new PermissionChangeHandlerDescriptor('flz_kapazitaet', 'Kapazitätsmeldungen', '1.0', ['right-change']);
    }

    public function supports(string $objectType, string $object, string $appId): bool
    {
        return $appId === 'flz_kapazitaet';
    }

    public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool
    {
        return $appId === 'flz_kapazitaet' && in_array($permission, self::WRITABLE_PERMISSIONS, true);
    }

    public function grant(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function revoke(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        return $this->access->setGroupAssigned($permission, $group, true);
    }

    public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        return $this->access->setGroupAssigned($permission, $group, false);
    }
}
