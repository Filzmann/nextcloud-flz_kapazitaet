<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Migration;

use Closure;
use OCA\FlzKapazitaet\Service\AccessService;
use OCP\DB\ISchemaWrapper;
use OCP\IAppConfig;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Graduelle Berechtigungen: Fremd-Löschen von Kapazitäten wird über einen eigenen
 * AppConfig-Schlüssel (office_delete_groups) gesteuert. Bestandsanlagen erben die
 * bisherigen Büro-Gruppen (additiv, idempotent); Frischinstallationen erben ebenfalls
 * die Büro-Gruppen, solange der Schlüssel nicht gesetzt ist.
 */
final class Version000004Date202612290001 extends SimpleMigrationStep
{
    // Nullable, damit Schema-Tests die Migration ohne DI-Kontext anwenden können.
    public function __construct(private readonly ?IAppConfig $appConfig = null) {}

    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper
    {
        return null;
    }

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void
    {
        if ($this->appConfig === null) {
            return;
        }
        $existing = $this->appConfig->getValueString(AccessService::APP_ID, AccessService::KEY_OFFICE_DELETE_GROUPS, "\0unset");
        if ($existing !== "\0unset") {
            return;
        }
        $office = $this->appConfig->getValueString(AccessService::APP_ID, AccessService::KEY_OFFICE_GROUPS, AccessService::DEFAULT_OFFICE_GROUPS);
        $this->appConfig->setValueString(AccessService::APP_ID, AccessService::KEY_OFFICE_DELETE_GROUPS, $office);
    }
}
