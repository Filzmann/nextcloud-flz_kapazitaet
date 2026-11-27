<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Migration;

use Closure;
use OCP\IDBConnection;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * DB-seitige Garantie gegen Dubletten: (assistant_uid, day, restriction) ist eindeutig.
 * Die appseitige Prüfung in CapacityWorkflow (findExisting, 400) bleibt bestehen;
 * der Unique-Index ist der Backstop gegen Race-Conditions zwischen Prüfung und Einfügen.
 *
 * Bestandsdaten: Vor dem Anlegen des Unique-Index werden Dubletten bereinigt
 * (preSchemaChange). Pro (assistant_uid, day, restriction) bleibt der älteste
 * Eintrag (kleinste id) erhalten, alle jüngeren Duplikate werden gelöscht.
 */
final class Version000003Date202611260001 extends SimpleMigrationStep
{
    public function __construct(private readonly IDBConnection $db)
    {
    }

    public function preSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void
    {
        // Dubletten entfernen, ältester Eintrag je (assistant_uid, day, restriction) bleibt erhalten
        $this->db->executeStatement(
            'DELETE t1 FROM *PREFIX*flz_kapazitaet_cap t1 INNER JOIN *PREFIX*flz_kapazitaet_cap t2'
            . ' ON t1.assistant_uid = t2.assistant_uid AND t1.day = t2.day AND t1.restriction = t2.restriction AND t1.id > t2.id'
        );
    }

    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper
    {
        $schema = $schemaClosure();
        if ($schema->hasTable('flz_kapazitaet_cap')) {
            $table = $schema->getTable('flz_kapazitaet_cap');
            if (!$table->hasIndex('flz_kap_as_day_restr_uq')) {
                $table->addUniqueIndex(['assistant_uid', 'day', 'restriction'], 'flz_kap_as_day_restr_uq');
            }
        }
        return $schema;
    }
}
