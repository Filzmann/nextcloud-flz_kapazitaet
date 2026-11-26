<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

final class Version000001Date202611260001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();
        if (!$schema->hasTable('flz_kapazitaet_cap')) {
            $t = $schema->createTable('flz_kapazitaet_cap');
            $t->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
            $t->addColumn('assistant_uid', Types::STRING, ['length' => 255, 'notnull' => true]);
            $t->addColumn('day', Types::DATE_IMMUTABLE, ['notnull' => true]);
            $t->addColumn('restriction', Types::STRING, ['length' => 16, 'notnull' => true, 'default' => '']);
            $t->addColumn('note', Types::STRING, ['length' => 500, 'notnull' => false]);
            $t->addColumn('created_by', Types::STRING, ['length' => 255, 'notnull' => true]);
            $t->addColumn('created_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->addColumn('updated_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->setPrimaryKey(['id']);
            $t->addIndex(['assistant_uid', 'day'], 'flz_kap_as_day');
        }
        return $schema;
    }
}
