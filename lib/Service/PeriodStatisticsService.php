<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

class PeriodStatisticsService {

    private bool $reuseDailyReports = false;

    private array $dailyReportCache = [];

    public function beginReportReuse(): void {
        $this->dailyReportCache = [];
        $this->reuseDailyReports = true;
    }

    public function endReportReuse(): void {
        $this->dailyReportCache = [];
        $this->reuseDailyReports = false;
    }

    private function getDailyReport(
        string $date,
        string $timezone
    ): array {

        if (!$this->reuseDailyReports) {
            return $this->dailyStatistics
                ->getDailyStatistics(
                    $date,
                    $timezone,
                    true
                );
        }

        $key = $timezone . ':' . $date;

        if (!isset($this->dailyReportCache[$key])) {

            $this->dailyReportCache[$key] =
                $this->dailyStatistics
                    ->getDailyStatistics(
                        $date,
                        $timezone,
                        true
                    );
        }

        return $this->dailyReportCache[$key];
    }

    public function __construct(
        private WeatherStatisticsService $dailyStatistics,
        private PeriodRainfallService $periodRainfall
    ) {
    }

    private function percentage(
        int $actual,
        int $expected
    ): ?float {

        return $expected > 0
            ? round(min(100, $actual / $expected * 100), 2)
            : null;
    }

    public function getMonthlyStatistics(
        string $month,
        string $timezone = 'UTC'
    ): array {

        $zone = new DateTimeZone($timezone);

        $start = DateTimeImmutable::createFromFormat(
            '!Y-m',
            $month,
            $zone
        );

        if (
            $start === false
            || $start->format('Y-m') !== $month
        ) {
            throw new InvalidArgumentException(
                'Invalid report month.'
            );
        }

        return $this->getPeriodStatistics(
            $start->format('Y-m-d'),
            $start->modify('+1 month')->format('Y-m-d'),
            $timezone
        );
    }

    public function getPeriodStatistics(
        string $startDate,
        string $endDate,
        string $timezone = 'UTC'
    ): array {

        $zone = new DateTimeZone($timezone);

        $start = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $startDate,
            $zone
        );

        $end = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $endDate,
            $zone
        );

        if (
            $start === false
            || $end === false
            || $start->format('Y-m-d') !== $startDate
            || $end->format('Y-m-d') !== $endDate
            || $end <= $start
            || $start->getTimestamp() < 0
            || $start->getTimestamp() > time()
            || $start->diff($end)->days > 366
        ) {
            throw new InvalidArgumentException(
                'Invalid reporting period.'
            );
        }

        $now = time();

        $from = $start->getTimestamp();
        $to = $end->getTimestamp();

        $duration = $to - $from;

        $totalDays = $start->diff($end)->days;

        $expected = intdiv($to + 299, 300)
            - intdiv($from + 299, 300);

        $expectedSoFar = 0;
        $observations = 0;

        $daysWithData = 0;
        $completeDays = 0;
        $partialDays = 0;
        $missingDays = 0;
        $elapsedDays = 0;

        $firstRecording = null;
        $lastRecording = null;

        $measurements = [];
        $dailyBreakdown = [];

        $windX = 0.0;
        $windY = 0.0;
        $windWeight = 0.0;
        $windSamples = 0;

        $solarEnergy = 0.0;
        $solarSamples = 0;

        $frostDays = 0;
        $frostFreeDays = 0;
        $unknownFrostDays = 0;

        for (
            $day = $start;
            $day < $end;
            $day = $day->modify('+1 day')
        ) {

            if ($day->getTimestamp() > $now) {
                break;
            }

            $date = $day->format('Y-m-d');

            $report = $this->getDailyReport(
                $date,
                $timezone
            );

            $elapsedDays++;

            $coverage = $report['coverage'];
            $aggregation = $report['aggregation'];

            $observations += $coverage['observations'];

            $expectedSoFar +=
                $coverage['expected_so_far'];

            if ($coverage['observations'] > 0) {

                $daysWithData++;

                if ($coverage['complete']) {
                    $completeDays++;
                } else {
                    $partialDays++;
                }

                $firstRecording ??=
                    $coverage['first_recording'];

                $lastRecording =
                    $coverage['last_recording'];

            } else {
                $missingDays++;
            }

            foreach (
                $report['measurements'] as $metric => $data
            ) {

                if (!isset($measurements[$metric])) {

                    $measurements[$metric] = [
                        'minimum' => null,
                        'minimum_time' => null,
                        'maximum' => null,
                        'maximum_time' => null,
                        'average' => null,
                        'sum' => 0.0,
                        'samples' => 0,
                        'unit' => $data['unit'],
                    ];
                }

                $combined = &$measurements[$metric];

                if ($data['samples'] > 0) {

                    $combined['sum'] +=
                        $aggregation['measurement_sums'][$metric];

                    $combined['samples'] +=
                        $data['samples'];

                    if (
                        $combined['minimum'] === null
                        || $data['minimum'] < $combined['minimum']
                    ) {

                        $combined['minimum'] =
                            $data['minimum'];

                        $combined['minimum_time'] =
                            $data['minimum_time'];
                    }

                    if (
                        $combined['maximum'] === null
                        || $data['maximum'] > $combined['maximum']
                    ) {

                        $combined['maximum'] =
                            $data['maximum'];

                        $combined['maximum_time'] =
                            $data['maximum_time'];
                    }
                }

                unset($combined);
            }

            $windX += $aggregation['wind']['x'];
            $windY += $aggregation['wind']['y'];
            $windWeight += $aggregation['wind']['weight'];
            $windSamples += $aggregation['wind']['samples'];

            $solarEnergy += $aggregation['solar_wh_m2'];

            $solarSamples +=
                $report['solar_irradiation']['samples'];

            if ($report['frost']['observed'] === true) {

                $frostDays++;

            } elseif ($report['frost']['observed'] === false) {

                $frostFreeDays++;

            } else {

                $unknownFrostDays++;
            }

            $dailyBreakdown[] = [
                'date' => $date,
                'day_finished' => $report['day_finished'],
                'coverage' => $coverage,

                'temperature' =>
                    $report['measurements']['outdoor_temp'],

                'humidity' =>
                    $report['measurements']['outdoor_humidity'],

                'pressure' =>
                    $report['measurements']['pressure_relative'],

                'wind_speed' =>
                    $report['measurements']['wind_speed'],

                'wind_gust' =>
                    $report['measurements']['wind_gust'],

                'rainfall' => $report['rainfall'],

                'solar_irradiation' =>
                    $report['solar_irradiation'],

                'frost' => $report['frost'],
            ];
        }

        foreach ($measurements as &$data) {

            if ($data['samples'] > 0) {

                $data['average'] = round(
                    $data['sum'] / $data['samples'],
                    4
                );
            }

            $data['coverage_percent'] =
                $this->percentage(
                    $data['samples'],
                    $expected
                );

            unset($data['sum']);
        }

        unset($data);

        $meanDirection = null;
        $directionStrength = null;

        if ($windWeight > 0) {

            $directionStrength = sqrt(
                $windX ** 2 + $windY ** 2
            ) / $windWeight;

            if ($directionStrength > 0.000001) {

                $meanDirection = round(
                    fmod(
                        rad2deg(atan2($windY, $windX)) + 360,
                        360
                    ),
                    1
                );

                if ($meanDirection >= 360) {
                    $meanDirection = 0.0;
                }
            }
        }

        return [
            'start_date' => $startDate,
            'end_date_exclusive' => $endDate,
            'timezone' => $timezone,

            'from' => $from,
            'to' => $to,
            'duration_seconds' => $duration,

            'period_finished' => $now >= $to,

            'coverage' => [
                'observations' => $observations,
                'expected' => $expected,
                'expected_so_far' => $expectedSoFar,

                'percent' => $this->percentage(
                    $observations,
                    $expected
                ),

                'elapsed_percent' => $this->percentage(
                    $observations,
                    $expectedSoFar
                ),

                'complete' =>
                    $now >= $to
                    && $observations === $expected
                    && $expected > 0,

                'first_recording' => $firstRecording,
                'last_recording' => $lastRecording,

                'total_days' => $totalDays,
                'elapsed_days' => $elapsedDays,
                'days_with_data' => $daysWithData,
                'complete_days' => $completeDays,
                'partial_days' => $partialDays,
                'missing_days' => $missingDays,
                'future_days' => $totalDays - $elapsedDays,
            ],

            'measurements' => $measurements,

            'rainfall' => $this->periodRainfall->getStatistics(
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

                'samples' => $windSamples,
            ],

            'solar_irradiation' => [
                'estimated_wh_m2' => $solarSamples > 0
                    ? round($solarEnergy, 2)
                    : null,

                'samples' => $solarSamples,
                'estimated' => true,
            ],

            'frost' => [
                'observed_days' => $frostDays,
                'frost_free_days' => $frostFreeDays,
                'unknown_days' => $unknownFrostDays,
                'threshold_c' => 0,
            ],

            'daily_breakdown' => $dailyBreakdown,
        ];
    }
}
