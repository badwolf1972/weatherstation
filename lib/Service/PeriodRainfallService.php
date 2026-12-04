<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

class PeriodRainfallService {

    public function __construct(
        private RainfallHistoryService $history,
        private RainfallCalculator $calculator,
        private RainfallAggregator $aggregator
    ) {
    }

    public function getStatistics(
        int $from,
        int $to,
        string $timezone = 'UTC'
    ): array {

        if (
            $from < 0
            || $to <= $from
            || $from > time()
            || $to - $from > 367 * 86400
        ) {
            throw new InvalidArgumentException(
                'Invalid rainfall reporting period.'
            );
        }

        $zone = new DateTimeZone($timezone);
        $now = time();

        $data = $this->history->getReadings(
            $from,
            $to
        );

        $results = [];

        foreach (['traditional', 'piezo'] as $type) {

            $points = $this->calculator->calculateHistoricalSeries(
                $data['readings'][$type],
                $data['baseline'][$type],
                $data['configurations']
            );

            $daily = $this->aggregator->aggregate(
                $points,
                $from,
                $to,
                86400,
                $timezone
            );

            $total = 0.0;
            $knownIntervals = 0;
            $uncertainIntervals = 0;
            $coveredSeconds = 0;

            $boundaryRainfall = 0.0;

            $maximumRate = null;
            $maximumRateTime = null;
            $rateSamples = 0;

            foreach ($points as $point) {

                $timestamp = (int) $point['timestamp'];

                if (
                    $timestamp >= $from
                    && $timestamp < $to
                    && $point['rain_rate'] !== null
                ) {

                    $rateSamples++;

                    if (
                        $maximumRate === null
                        || $point['rain_rate'] > $maximumRate
                    ) {

                        $maximumRate = $point['rain_rate'];
                        $maximumRateTime = $timestamp;
                    }
                }

                if (
                    $timestamp <= $from
                    || $timestamp > $to
                ) {
                    continue;
                }

                $interval = $point['interval_seconds'];

                if (
                    $point['rainfall'] === null
                    || $interval === null
                    || $interval <= 0
                ) {

                    $uncertainIntervals++;
                    continue;
                }

                $previous = $timestamp - $interval;

                if ($previous < $from) {

                    $boundaryRainfall += $point['rainfall'];

                    $uncertainIntervals++;
                    continue;
                }

                $total += $point['rainfall'];

                $knownIntervals++;
                $coveredSeconds += $interval;

                if (!in_array(
                    $point['status'],
                    ['valid', 'scheduled_reset_recovered'],
                    true
                )) {
                    $uncertainIntervals++;
                }
            }

            $wetDays = 0;
            $dryDays = 0;
            $unknownDays = 0;
            $incompleteDays = 0;
            $futureDays = 0;

            $wettestDay = null;
            $wettestDayRainfall = null;
            $wettestDayComplete = null;

            $dailyBreakdown = [];

            foreach ($daily['points'] as $entry) {

                $timestamp = $entry['timestamp'];

                $date = (
                    new DateTimeImmutable('@' . $timestamp)
                )->setTimezone($zone)->format('Y-m-d');

                if ($timestamp > $now) {

                    $futureDays++;
                    continue;
                }

                $rainfall = $entry['rainfall'];

                $complete = $entry['complete']
                    && $now >= (
                        $timestamp
                        + $entry['duration_seconds']
                    );

                if (!$complete) {
                    $incompleteDays++;
                }

                if ($rainfall !== null && $rainfall > 0) {

                    $wetDays++;

                    if (
                        $wettestDayRainfall === null
                        || $rainfall > $wettestDayRainfall
                    ) {

                        $wettestDay = $date;
                        $wettestDayRainfall = $rainfall;
                        $wettestDayComplete = $complete;
                    }

                    $classification = 'wet';

                } elseif (
                    $rainfall !== null
                    && $rainfall == 0
                    && $complete
                ) {

                    $dryDays++;
                    $classification = 'dry';

                } else {

                    $unknownDays++;
                    $classification = 'unknown';
                }

                $dailyBreakdown[] = [
                    'date' => $date,
                    'rainfall' => $rainfall,
                    'maximum_rate' => $entry['maximum_rate'],
                    'coverage_percent' =>
                        $entry['coverage_percent'],
                    'complete' => $complete,
                    'classification' => $classification,
                    'known_intervals' =>
                        $entry['known_intervals'],
                    'uncertain_intervals' =>
                        $entry['uncertain_intervals'],
                ];
            }

            $duration = $to - $from;

            $elapsedDuration = max(
                0,
                min($to, $now) - $from
            );

            $knownTotal = $knownIntervals > 0
                ? round($total, 4)
                : null;

            $dailyTotal = $daily['known_total'];

            $unallocatedWithinPeriod = $knownTotal !== null
                ? round(
                    max(0, $knownTotal - ($dailyTotal ?? 0)),
                    4
                )
                : null;

            $results[$type] = [

                'total' => $knownTotal,

                'daily_allocated_total' => $dailyTotal,

                'unallocated_within_period' =>
                    $unallocatedWithinPeriod,

                'boundary_unallocated_rainfall' =>
                    round($boundaryRainfall, 4),

                'maximum_rate' => $maximumRate,
                'maximum_rate_time' => $maximumRateTime,
                'rate_samples' => $rateSamples,

                'known_intervals' => $knownIntervals,
                'uncertain_intervals' => $uncertainIntervals,
                'covered_seconds' => $coveredSeconds,

                'coverage_percent' => round(
                    min(
                        100,
                        $coveredSeconds / $duration * 100
                    ),
                    2
                ),

                'elapsed_coverage_percent' =>
                    $elapsedDuration > 0
                        ? round(
                            min(
                                100,
                                $coveredSeconds
                                    / $elapsedDuration * 100
                            ),
                            2
                        )
                        : null,

                'complete' =>
                    $now >= $to
                    && $coveredSeconds >= $duration
                    && $uncertainIntervals === 0,

                'wet_days' => $wetDays,
                'dry_days' => $dryDays,
                'unknown_days' => $unknownDays,
                'incomplete_days' => $incompleteDays,
                'future_days' => $futureDays,

                'wettest_day' => [
                    'date' => $wettestDay,
                    'rainfall' => $wettestDayRainfall,
                    'complete' => $wettestDayComplete,
                ],

                'unit' => 'mm',
                'rate_unit' => 'mm/h',

                'daily_breakdown' => $dailyBreakdown,
            ];
        }

        return $results;
    }
}
