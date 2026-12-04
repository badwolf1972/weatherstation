<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

use OCP\IDBConnection;
use OCP\DB\QueryBuilder\IQueryBuilder;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

class WeatherStatisticsService {

    private const SAMPLE_INTERVAL = 300;

    private const METRICS = [
        'outdoor_temp' => 'C',
        'indoor_temp' => 'C',
        'outdoor_humidity' => '%',
        'indoor_humidity' => '%',
        'feels_like' => 'C',
        'dew_point' => 'C',
        'pressure_relative' => 'hPa',
        'pressure_absolute' => 'hPa',
        'wind_speed' => 'm/s',
        'wind_gust' => 'm/s',
        'solar_radiation' => 'W/m²',
        'uv_index' => '',
        'vpd' => 'kPa',
    ];

    public function __construct(
        private IDBConnection $db,
        private RainfallHistoryService $rainfallHistory,
        private RainfallCalculator $rainfallCalculator,
        private RainfallAggregator $rainfallAggregator
    ) {
    }

    private function emptyStatistics(): array {

        return [
            'minimum' => null,
            'minimum_time' => null,
            'maximum' => null,
            'maximum_time' => null,
            'average' => null,
            'sum' => 0.0,
            'samples' => 0,
        ];
    }

    private function addMeasurement(
        array &$statistics,
        mixed $value,
        int $timestamp
    ): void {

        if (!is_numeric($value)) {
            return;
        }

        $value = (float) $value;

        if (!is_finite($value)) {
            return;
        }

        if (
            $statistics['minimum'] === null
            || $value < $statistics['minimum']
        ) {
            $statistics['minimum'] = $value;
            $statistics['minimum_time'] = $timestamp;
        }

        if (
            $statistics['maximum'] === null
            || $value > $statistics['maximum']
        ) {
            $statistics['maximum'] = $value;
            $statistics['maximum_time'] = $timestamp;
        }

        $statistics['sum'] += $value;
        $statistics['samples']++;
    }

    private function finishStatistics(
        array $statistics,
        int $expected
    ): array {

        if ($statistics['samples'] > 0) {

            $statistics['average'] = round(
                $statistics['sum']
                    / $statistics['samples'],
                4
            );
        }

        $statistics['coverage_percent'] = $expected > 0
            ? round(
                min(
                    100,
                    $statistics['samples']
                        / $expected * 100
                ),
                2
            )
            : null;

        unset($statistics['sum']);

        return $statistics;
    }

    private function getDailyRainfall(
        int $from,
        int $to,
        string $timezone
    ): array {

        $data = $this->rainfallHistory->getReadings(
            $from,
            $to
        );

        $rainfall = [];

        foreach (['traditional', 'piezo'] as $type) {

            $series = $this->rainfallCalculator
                ->calculateHistoricalSeries(
                    $data['readings'][$type],
                    $data['baseline'][$type],
                    $data['configurations']
                );

            $aggregated = $this->rainfallAggregator
                ->aggregate(
                    $series,
                    $from,
                    $to,
                    86400,
                    $timezone
                );

            $day = $aggregated['points'][0];

            $rainfall[$type] = [
                'total' => $day['rainfall'],
                'maximum_rate' => $day['maximum_rate'],
                'rate_samples' => $day['rate_samples'],
                'known_intervals' => $day['known_intervals'],
                'uncertain_intervals' =>
                    $day['uncertain_intervals'],
                'covered_seconds' => $day['covered_seconds'],
                'coverage_percent' => $day['coverage_percent'],
                'complete' => $day['complete'],
                'unallocated_rainfall' =>
                    $aggregated['unallocated_rainfall'],
                'unit' => 'mm',
                'rate_unit' => 'mm/h',
            ];
        }

        return $rainfall;
    }

    public function getDailyStatistics(
        string $date,
        string $timezone = 'UTC',
        bool $includeAggregation = false
    ): array {

        $zone = new DateTimeZone($timezone);

        $start = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date,
            $zone
        );

        if (
            $start === false
            || $start->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                'Invalid report date.'
            );
        }

        $end = $start->modify('+1 day');

        $from = $start->getTimestamp();
        $to = $end->getTimestamp();

        $now = time();

        if ($from > $now || $from < 0) {
            throw new InvalidArgumentException(
                'Report date is outside the supported range.'
            );
        }

        $duration = $to - $from;

        $firstSlot = intdiv(
            $from + self::SAMPLE_INTERVAL - 1,
            self::SAMPLE_INTERVAL
        ) * self::SAMPLE_INTERVAL;

        $expected = max(
            0,
            intdiv(
                $to + self::SAMPLE_INTERVAL - 1,
                self::SAMPLE_INTERVAL
            ) - intdiv(
                $firstSlot,
                self::SAMPLE_INTERVAL
            )
        );

        $elapsedEnd = min($to, $now + 1);

        $expectedSoFar = max(
            0,
            intdiv(
                $elapsedEnd + self::SAMPLE_INTERVAL - 1,
                self::SAMPLE_INTERVAL
            ) - intdiv(
                $firstSlot,
                self::SAMPLE_INTERVAL
            )
        );

        $statistics = [];

        foreach (self::METRICS as $metric => $unit) {
            $statistics[$metric] =
                $this->emptyStatistics();
        }

        $qb = $this->db->getQueryBuilder();

        $qb->select(
            'sample_slot',
            'recorded_at',
            'wind_direction',
            ...array_keys(self::METRICS)
        )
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

        $observations = 0;
        $firstRecording = null;
        $lastRecording = null;

        $windX = 0.0;
        $windY = 0.0;
        $windWeight = 0.0;
        $directionSamples = 0;

        $solarEnergy = 0.0;
        $solarSamples = 0;

        try {

            while ($row = $result->fetchAssociative()) {

                $timestamp = (int) $row['recorded_at'];

                $observations++;

                $firstRecording ??= $timestamp;
                $lastRecording = $timestamp;

                foreach (self::METRICS as $metric => $unit) {

                    $this->addMeasurement(
                        $statistics[$metric],
                        $row[$metric] ?? null,
                        $timestamp
                    );
                }

                // Speed-weighted circular wind direction.
                if (
                    is_numeric($row['wind_direction'])
                    && is_numeric($row['wind_speed'])
                ) {

                    $direction =
                        (float) $row['wind_direction'];

                    $speed =
                        (float) $row['wind_speed'];

                    if (
                        is_finite($direction)
                        && is_finite($speed)
                        && $direction >= 0
                        && $direction <= 360
                        && $speed > 0
                    ) {

                        $radians = deg2rad($direction);

                        $windX += cos($radians) * $speed;
                        $windY += sin($radians) * $speed;
                        $windWeight += $speed;

                        $directionSamples++;
                    }
                }

                // Estimated irradiation from recorded samples.
                if (is_numeric($row['solar_radiation'])) {

                    $solar =
                        (float) $row['solar_radiation'];

                    if (is_finite($solar) && $solar >= 0) {

                        $solarEnergy += $solar
                            * self::SAMPLE_INTERVAL
                            / 3600;

                        $solarSamples++;
                    }
                }
            }

        } finally {
            $result->closeCursor();
        }

        $measurementSums = [];

        foreach (self::METRICS as $metric => $unit) {

            $measurementSums[$metric] =
                $statistics[$metric]['sum'];

            $statistics[$metric] =
                $this->finishStatistics(
                    $statistics[$metric],
                    $expected
                );

            $statistics[$metric]['unit'] = $unit;
        }

        $meanDirection = null;
        $directionStrength = null;

        if ($windWeight > 0) {

            $directionStrength = sqrt(
                $windX ** 2 + $windY ** 2
            ) / $windWeight;

            if ($directionStrength > 0.000001) {

                $meanDirection = fmod(
                    rad2deg(atan2($windY, $windX))
                        + 360,
                    360
                );

                $meanDirection = round(
                    $meanDirection,
                    1
                );

                if ($meanDirection >= 360) {
                    $meanDirection = 0.0;
                }
            }
        }

        $minimumTemperature =
            $statistics['outdoor_temp']['minimum'];

        $temperatureComplete =
            $now >= $to
            && $statistics['outdoor_temp']['samples']
                === $expected
            && $expected > 0;

        $frost = null;

        if (
            $minimumTemperature !== null
            && $minimumTemperature < 0
        ) {
            $frost = true;
        } elseif ($temperatureComplete) {
            $frost = false;
        }

        $report = [
            'date' => $date,
            'timezone' => $timezone,
            'from' => $from,
            'to' => $to,
            'duration_seconds' => $duration,
            'day_finished' => $now >= $to,

            'coverage' => [
                'observations' => $observations,
                'expected' => $expected,
                'expected_so_far' => $expectedSoFar,

                'percent' => $expected > 0
                    ? round(
                        min(
                            100,
                            $observations / $expected * 100
                        ),
                        2
                    )
                    : null,

                'elapsed_percent' => $expectedSoFar > 0
                    ? round(
                        min(
                            100,
                            $observations
                                / $expectedSoFar * 100
                        ),
                        2
                    )
                    : null,

                'complete' =>
                    $now >= $to
                    && $observations === $expected
                    && $expected > 0,

                'first_recording' => $firstRecording,
                'last_recording' => $lastRecording,
            ],

            'measurements' => $statistics,

            'rainfall' => $this->getDailyRainfall(
                $from,
                $to,
                $timezone
            ),

            'wind_direction' => [
                'mean_degrees' => $meanDirection,
                'directional_strength' =>
                    $directionStrength !== null
                        ? round($directionStrength, 4)
                        : null,
                'samples' => $directionSamples,
            ],

            'solar_irradiation' => [
                'estimated_wh_m2' => $solarSamples > 0
                    ? round($solarEnergy, 2)
                    : null,
                'samples' => $solarSamples,
                'estimated' => true,
            ],

            'frost' => [
                'observed' => $frost,
                'threshold_c' => 0,
            ],
        ];

        if ($includeAggregation) {

            $report['aggregation'] = [
                'measurement_sums' => $measurementSums,

                'wind' => [
                    'x' => $windX,
                    'y' => $windY,
                    'weight' => $windWeight,
                    'samples' => $directionSamples,
                ],

                'solar_wh_m2' => $solarEnergy,
            ];
        }

        return $report;
    }
}
