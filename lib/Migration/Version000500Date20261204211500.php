<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000500Date20261204211500 extends SimpleMigrationStep {

    public function changeSchema(
        IOutput $output,
        Closure $schemaClosure,
        array $options
    ): ?ISchemaWrapper {

        $schema = $schemaClosure();

        if (!$schema->hasTable('weatherstation_rain_config')) {

            $table = $schema->createTable(
                'weatherstation_rain_config'
            );

            $table->addColumn('id', 'bigint', [
                'autoincrement' => true,
                'notnull' => true,
                'unsigned' => true,
            ]);

            $table->addColumn('gateway_ip', 'string', [
                'length' => 45,
                'notnull' => true,
            ]);

            $table->addColumn('timezone', 'string', [
                'length' => 100,
                'notnull' => true,
            ]);

            foreach ([
                'daily_reset_hour',
                'weekly_reset_day',
                'annual_reset_month',
            ] as $field) {

                $table->addColumn($field, 'integer', [
                    'notnull' => true,
                    'unsigned' => true,
                ]);
            }

            foreach ([
                'first_observed',
                'last_confirmed',
            ] as $field) {

                $table->addColumn($field, 'bigint', [
                    'notnull' => true,
                    'unsigned' => true,
                ]);
            }

            $table->setPrimaryKey(['id']);

            $table->addIndex(
                ['gateway_ip', 'first_observed'],
                'ws_rain_cfg_time_idx'
            );
        }

        return $schema;
    }
}
