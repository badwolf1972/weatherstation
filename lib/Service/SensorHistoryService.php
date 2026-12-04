<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

use OCP\IDBConnection;
use OCP\IConfig;

class SensorHistoryService {

    private const MODEL_METRICS = [
        'wh31' => [
            'temperature',
            'humidity',
        ],
        'wh34' => [
            'temperature',
        ],
        'wh41' => [
            'pm25',
            'pm25_average',
            'aqi',
        ],
        'wh51' => [
            'soil_moisture',
        ],
    ];

    public function __construct(
        private IDBConnection $db,
        private IConfig $config
    ) {
    }

    public function getSensors(): array {

        $names = json_decode(
            $this->config->getAppValue(
                'weatherstation',
                'sensor_names',
                '{}'
            ),
            true
        );

        if (!is_array($names)) {
            $names = [];
        }

        $qb = $this->db->getQueryBuilder();

        $qb->select(
            'sensor_id',
            'sensor_model'
        )
            ->selectAlias(
                $qb->func()->max('channel'),
                'channel'
            )
            ->from('weatherstation_sensors')
            ->where(
                $qb->expr()->isNotNull('sensor_id')
            )
            ->groupBy(
                'sensor_id',
                'sensor_model'
            )
            ->orderBy('sensor_model', 'ASC')
            ->addOrderBy('channel', 'ASC');

        $result = $qb->executeQuery();

        $sensors = [];

        try {

            while ($row = $result->fetchAssociative()) {

                $id = strtoupper(
                    (string) $row['sensor_id']
                );

                $model = strtolower(
                    (string) $row['sensor_model']
                );

                $channel = (int) $row['channel'];

                if (!preg_match(
                    '/^[A-F0-9]{1,32}$/',
                    $id
                )) {
                    continue;
                }

                $defaultName = strtoupper($model);

                if ($channel > 0) {
                    $defaultName .= ' CH' . $channel;
                }

                $metrics =
                    self::MODEL_METRICS[$model] ?? [];

                $metrics[] = 'rssi';
                $metrics[] = 'battery_code';
                $metrics[] = 'availability';

                $sensors[] = [
                    'sensor_id' => $id,
                    'sensor_model' => $model,
                    'channel' => $channel,
                    'name' => $names[$id] ?? $defaultName,
                    'default_name' => $defaultName,
                    'metrics' => $metrics,
                ];
            }

        } finally {

            $result->closeCursor();
        }

        return $sensors;
    }
}
