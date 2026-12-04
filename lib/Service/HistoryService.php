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
        int $to
    ): array {

        if (!array_key_exists($metric, self::METRICS)) {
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

        $qb = $this->db->getQueryBuilder();

        $qb->select('sample_slot', $metric)
            ->from('weatherstation_obs')
            ->where(
                $qb->expr()->gte(
                    'sample_slot',
                    $qb->createNamedParameter(
                        $from,
                        IQueryBuilder::PARAM_INT
                    )
                )
            )
            ->andWhere(
                $qb->expr()->lt(
                    'sample_slot',
                    $qb->createNamedParameter(
                        $to,
                        IQueryBuilder::PARAM_INT
                    )
                )
            )
            ->orderBy('sample_slot', 'ASC');

        $result = $qb->executeQuery();

        $buckets = [];

        $minimum = null;
        $maximum = null;
        $sum = 0.0;
        $count = 0;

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
                        'count' => 0,
                        'min' => null,
                        'max' => null,
                    ];
                }

                if ($row[$metric] === null) {
                    continue;
                }

                $value = (float) $row[$metric];

                $entry = &$buckets[$bucket];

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
                'average' => round(
                    $bucket['sum'] / $bucket['count'],
                    4
                ),
                'min' => round($bucket['min'], 4),
                'max' => round($bucket['max'], 4),
                'samples' => $bucket['count'],
            ];
        }

        return [
            'metric' => $metric,
            'unit' => self::METRICS[$metric],
            'from' => $from,
            'to' => $to,
            'resolution' => $resolution,
            'statistics' => [
                'min' => $minimum === null
                    ? null : round($minimum, 4),
                'max' => $maximum === null
                    ? null : round($maximum, 4),
                'average' => $count > 0
                    ? round($sum / $count, 4) : null,
                'samples' => $count,
            ],
            'points' => $points,
        ];
    }
}
