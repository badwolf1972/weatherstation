<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

use OCP\IDBConnection;
use OCP\DB\QueryBuilder\IQueryBuilder;
use InvalidArgumentException;

class HistoryService {

    private const METRICS = [
        'outdoor_temp'      => 'C',
        'indoor_temp'       => 'C',
        'feels_like'        => 'C',
        'dew_point'         => 'C',
        'outdoor_humidity'  => '%',
        'indoor_humidity'   => '%',
        'pressure_relative' => 'hPa',
        'pressure_absolute' => 'hPa',
        'wind_speed'        => 'm/s',
        'wind_gust'         => 'm/s',
        'solar_radiation'   => 'W/m²',
        'uv_index'          => '',
        'vpd'               => 'kPa',
    ];

    private const SENSOR_METRICS = [
        'temperature'   => 'C',
        'humidity'      => '%',
        'soil_moisture' => '%',
        'pm25'          => 'µg/m³',
        'pm25_average'  => 'µg/m³',
        'aqi'           => '',
        'rssi'          => 'dBm',
        'battery_code'  => 'code',
        'availability'  => '%',
    ];

    public function __construct(
        private IDBConnection $db
    ) {
    }

    private function resolution(int $duration): int {

        return match (true) {
            $duration <= 86400    => 300,
            $duration <= 604800   => 1800,
            $duration <= 2592000  => 3600,
            $duration <= 7776000  => 10800,
            default               => 86400,
        };
    }

    public function getHistory(
        string $metric,
        int $from,
        int $to,
        ?string $sensorId = null,
        ?string $sensorModel = null
    ): array {

        $isSensor = $sensorId !== null;

        $metrics = $isSensor
            ? self::SENSOR_METRICS
            : self::METRICS;

        if ($isSensor && (
            !preg_match('/^[A-F0-9]{1,32}$/i', $sensorId) ||
            $sensorModel === null ||
            !preg_match('/^[a-z0-9_]{1,16}$/i', $sensorModel)
        )) {
            throw new InvalidArgumentException(
                'Invalid sensor identity.'
            );
        }

        if (!array_key_exists($metric, $metrics)) {
            throw new InvalidArgumentException(
                'Unsupported weather metric.'
            );
        }

        if ($from < 0 || $to <= $from) {
            throw new InvalidArgumentException(
                'Invalid historical date range.'
            );
        }

        if (($to - $from) > 366 * 86400) {
            throw new InvalidArgumentException(
                'Maximum historical range is 366 days.'
            );
        }

        $resolution = $this->resolution($to - $from);

        $isBattery = $metric === 'battery_code';
        $isAvailability = $metric === 'availability';
        $column = $isAvailability ? 'rssi' : $metric;

        $qb = $this->db->getQueryBuilder();

        if ($isSensor) {

            $qb->select('o.sample_slot', 's.' . $column)
                ->from('weatherstation_obs', 'o')
                ->innerJoin(
                    'o',
                    'weatherstation_sensors',
                    's',
                    $qb->expr()->eq(
                        'o.id',
                        's.observation_id'
                    )
                );

        } else {

            $qb->select('o.sample_slot', 'o.' . $metric)
                ->from('weatherstation_obs', 'o');
        }

        $qb->where(
                $qb->expr()->gte(
                    'o.sample_slot',
                    $qb->createNamedParameter(
                        $from,
                        IQueryBuilder::PARAM_INT
                    )
                )
            )
            ->andWhere(
                $qb->expr()->lt(
                    'o.sample_slot',
                    $qb->createNamedParameter(
                        $to,
                        IQueryBuilder::PARAM_INT
                    )
                )
            )
            ->orderBy('o.sample_slot', 'ASC');

        if ($isSensor) {

            $qb->andWhere(
                $qb->expr()->eq(
                    's.sensor_id',
                    $qb->createNamedParameter(
                        strtoupper($sensorId)
                    )
                )
            )->andWhere(
                $qb->expr()->eq(
                    's.sensor_model',
                    $qb->createNamedParameter(
                        strtolower($sensorModel)
                    )
                )
            );
        }

        if ($isBattery) {
            $qb->addSelect('s.rssi');
        }

        $result = $qb->executeQuery();

        $buckets = [];

        $minimum = null;
        $maximum = null;
        $sum = 0.0;
        $count = 0;
        $latest = null;

        try {

            while ($row = $result->fetchAssociative()) {

                $timestamp = (int) $row['sample_slot'];

                $bucket = intdiv(
                    $timestamp,
                    $resolution
                ) * $resolution;

                if (!isset($buckets[$bucket])) {

                    $buckets[$bucket] = [
                        'timestamp' => $bucket,
                        'sum' => 0.0,
                        'latest' => null,
                        'count' => 0,
                        'min' => null,
                        'max' => null,
                    ];
                }

                if ($isAvailability) {
                    $value = $row['rssi'] !== null
                        && (float) $row['rssi'] < 0
                        ? 100.0 : 0.0;
                } else {
                    if ($row[$metric] === null) {
                        continue;
                    }

                    $value = (float) $row[$metric];

                    if ($isBattery && (
                        $value === 9.0 ||
                        $value < 0 ||
                        $row['rssi'] === null ||
                        (float) $row['rssi'] >= 0
                    )) {
                        continue;
                    }
                }

                $latest = $value;

                $entry = &$buckets[$bucket];

                $entry['latest'] = $value;
                $entry['sum'] += $value;
                $entry['count']++;

                $entry['min'] = $entry['min'] === null
                    ? $value
                    : min($entry['min'], $value);

                $entry['max'] = $entry['max'] === null
                    ? $value
                    : max($entry['max'], $value);

                unset($entry);

                $minimum = $minimum === null
                    ? $value
                    : min($minimum, $value);

                $maximum = $maximum === null
                    ? $value
                    : max($maximum, $value);

                $sum += $value;
                $count++;
            }

        } finally {

            $result->closeCursor();
        }

        $points = [];

        $firstBucket = intdiv(
            $from,
            $resolution
        ) * $resolution;

        for (
            $timestamp = $firstBucket;
            $timestamp < $to;
            $timestamp += $resolution
        ) {

            $bucket = $buckets[$timestamp] ?? null;

            if ($bucket === null || $bucket['count'] === 0) {

                $points[] = [
                    'timestamp' => $timestamp,
                    'average' => null,
                    'min' => null,
                    'max' => null,
                    'samples' => 0,
                ];

                continue;
            }

            $points[] = [
                'timestamp' => $timestamp,
                'average' => $isBattery
                    ? null
                    : round(
                        $bucket['sum'] / $bucket['count'],
                        4
                    ),
                'latest' => $bucket['latest'],
                'min' => round($bucket['min'], 4),
                'max' => round($bucket['max'], 4),
                'samples' => $bucket['count'],
            ];
        }

        return [
            'metric' => $metric,
            'aggregation' => $isBattery ? 'latest' : 'average',
            'unit' => $metrics[$metric],
            'sensor_id' => $sensorId,
            'sensor_model' => $sensorModel,
            'from' => $from,
            'to' => $to,
            'resolution' => $resolution,
            'statistics' => [
                'min' => $minimum === null
                    ? null : round($minimum, 4),
                'max' => $maximum === null
                    ? null : round($maximum, 4),
                'average' => !$isBattery && $count > 0
                    ? round($sum / $count, 4) : null,
                'latest' => $latest,
                'samples' => $count,
            ],
            'points' => $points,
        ];
    }
}
