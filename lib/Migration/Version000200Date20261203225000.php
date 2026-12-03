<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000200Date20261203225000 extends SimpleMigrationStep {

    public function changeSchema(
        IOutput $output,
        Closure $schemaClosure,
        array $options
    ): ?ISchemaWrapper {

        $schema = $schemaClosure();

        // Main weather observations
        if (!$schema->hasTable('weatherstation_obs')) {

            $table = $schema->createTable('weatherstation_obs');

            $table->addColumn('id', 'bigint', [
                'autoincrement' => true,
                'notnull' => true,
                'unsigned' => true,
            ]);

            $table->addColumn('recorded_at', 'bigint', [
                'notnull' => true,
                'unsigned' => true,
            ]);

            $table->addColumn('sample_slot', 'bigint', [
                'notnull' => true,
                'unsigned' => true,
            ]);

            $fields = [
                'outdoor_temp',
                'outdoor_humidity',
                'feels_like',
                'dew_point',
                'indoor_temp',
                'indoor_humidity',
                'pressure_relative',
                'pressure_absolute',
                'wind_speed',
                'wind_gust',
                'wind_direction',
                'wind_daily_max',
                'solar_radiation',
                'uv_index',
                'vpd',
                'lightning_distance',
            ];

            foreach ($fields as $field) {
                $table->addColumn($field, 'float', [
                    'notnull' => false,
                ]);
            }

            $table->addColumn('lightning_count', 'integer', [
                'notnull' => false,
            ]);

            $table->addColumn('lightning_time', 'bigint', [
                'notnull' => false,
            ]);

            $table->setPrimaryKey(['id']);

            $table->addUniqueIndex(
                ['sample_slot'],
                'ws_obs_slot_uq'
            );

            $table->addIndex(
                ['recorded_at'],
                'ws_obs_time_idx'
            );
        }

        // Traditional and piezo rainfall
        if (!$schema->hasTable('weatherstation_rain')) {

            $table = $schema->createTable('weatherstation_rain');

            $table->addColumn('id', 'bigint', [
                'autoincrement' => true,
                'notnull' => true,
                'unsigned' => true,
            ]);

            $table->addColumn('observation_id', 'bigint', [
                'notnull' => true,
                'unsigned' => true,
            ]);

            $table->addColumn('rain_type', 'string', [
                'length' => 16,
                'notnull' => true,
            ]);

            foreach ([
                'rain_rate',
                'rain_daily',
                'rain_weekly',
                'rain_monthly',
                'rain_yearly',
            ] as $field) {

                $table->addColumn($field, 'float', [
                    'notnull' => false,
                ]);
            }

            $table->setPrimaryKey(['id']);

            $table->addUniqueIndex(
                ['observation_id', 'rain_type'],
                'ws_rain_obs_type_uq'
            );
        }

        // Additional wireless sensor readings
        if (!$schema->hasTable('weatherstation_sensors')) {

            $table = $schema->createTable(
                'weatherstation_sensors'
            );

            $table->addColumn('id', 'bigint', [
                'autoincrement' => true,
                'notnull' => true,
                'unsigned' => true,
            ]);

            $table->addColumn('observation_id', 'bigint', [
                'notnull' => true,
                'unsigned' => true,
            ]);

            $table->addColumn('sensor_id', 'string', [
                'length' => 32,
                'notnull' => false,
            ]);

            $table->addColumn('sensor_model', 'string', [
                'length' => 16,
                'notnull' => true,
            ]);

            $table->addColumn('channel', 'integer', [
                'notnull' => true,
            ]);

            foreach ([
                'temperature',
                'humidity',
                'soil_moisture',
                'pm25',
                'pm25_average',
                'aqi',
            ] as $field) {

                $table->addColumn($field, 'float', [
                    'notnull' => false,
                ]);
            }

            $table->addColumn('battery_code', 'integer', [
                'notnull' => false,
            ]);

            $table->addColumn('rssi', 'integer', [
                'notnull' => false,
            ]);

            $table->setPrimaryKey(['id']);

            $table->addUniqueIndex(
                ['observation_id', 'sensor_model', 'channel'],
                'ws_sensor_obs_uq'
            );

            $table->addIndex(
                ['sensor_id'],
                'ws_sensor_id_idx'
            );
        }

        return $schema;
    }
}
