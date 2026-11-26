<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Verbreitert die Einschränkungs-Spalte für kanonische Komma-Listen
 * (z. B. frueh,nacht; längste Kombination frueh,spaet,tag,nacht = 21 Zeichen).
 */
final class Version000002Date202611270001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();
        if ($schema->hasTable('flz_kapazitaet_cap')) {
            $column = $schema->getTable('flz_kapazitaet_cap')->getColumn('restriction');
            if ($column->getLength() < 32) $column->setLength(32);
        }
        return $schema;
    }
}
