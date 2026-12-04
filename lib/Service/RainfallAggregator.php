<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

use InvalidArgumentException;
use DateTimeImmutable;
use DateTimeZone;

class RainfallAggregator {

    public function aggregate(
        array $points,
        int $from,
        int $to,
        int $resolution,
        string $timezone = 'UTC'
    ): array {

        if ($from < 0 || $to <= $from
            || !in_array($resolution, [3600, 86400], true)
            || $to - $from > 367 * 86400) {

            throw new InvalidArgumentException(
                'Invalid rainfall aggregation parameters.'
            );
        }

        $zone = new DateTimeZone($timezone);

        $bucketStart = static function (
            int $timestamp
        ) use ($resolution, $zone): int {

            if ($resolution === 3600) {
                return intdiv($timestamp, 3600) * 3600;
            }

            return (new DateTimeImmutable('@' . $timestamp))
                ->setTimezone($zone)
                ->setTime(0, 0, 0)
                ->getTimestamp();
        };

        $bucketEnd = static function (
            int $timestamp
        ) use ($resolution, $zone): int {

            if ($resolution === 3600) {
                return $timestamp + 3600;
            }

            return (new DateTimeImmutable('@' . $timestamp))
                ->setTimezone($zone)
                ->modify('+1 day')
                ->getTimestamp();
        };

        $buckets = [];

        $first = $bucketStart($from);

        for (
            $timestamp = $first;
            $timestamp < $to;
            $timestamp = $bucketEnd($timestamp)
        ) {

            $buckets[$timestamp] = [
                'timestamp' => $timestamp,
                'duration_seconds' =>
                    $bucketEnd($timestamp) - $timestamp,
                'rainfall' => null,
                'maximum_rate' => null,
                'rate_samples' => 0,
                'samples' => 0,
                'known_intervals' => 0,
                'covered_seconds' => 0,
                'uncertain_intervals' => 0,
                'complete' => false,
            ];
        }

        $unallocated = 0.0;

        foreach ($points as $point) {

            $timestamp = (int) $point['timestamp'];

            // Rain rate belongs to the observation time.
            if (
                $timestamp >= $from
                && $timestamp < $to
                && $point['rain_rate'] !== null
            ) {

                $rateBucket = $bucketStart($timestamp);

                if (isset($buckets[$rateBucket])) {

                    $rateEntry = &$buckets[$rateBucket];

                    $rateEntry['rate_samples']++;

                    $rateEntry['maximum_rate'] =
                        $rateEntry['maximum_rate'] === null
                            ? $point['rain_rate']
                            : max(
                                $rateEntry['maximum_rate'],
                                $point['rain_rate']
                            );

                    unset($rateEntry);
                }
            }

            if ($timestamp <= $from || $timestamp > $to) {
                continue;
            }

            // An increment ending exactly on a boundary
            // belongs to the preceding aggregation period.
            $bucket = $bucketStart(
                max(0, $timestamp - 1)
            );

            if (!isset($buckets[$bucket])) {
                continue;
            }

            $entry = &$buckets[$bucket];

            $entry['samples']++;

            $interval = $point['interval_seconds'];

            $previous = $interval !== null
                ? $timestamp - $interval
                : null;

            if (
                $point['rainfall'] === null
                || $previous === null
                || $interval <= 0
            ) {

                $entry['uncertain_intervals']++;
                unset($entry);
                continue;
            }

            // Do not assign rainfall across bucket
            // or requested range boundaries.
            if (
                $previous < $bucket
                || $previous < $from
            ) {

                $unallocated += $point['rainfall'];

                $entry['uncertain_intervals']++;
                unset($entry);
                continue;
            }

            $entry['rainfall'] =
                ($entry['rainfall'] ?? 0.0)
                + $point['rainfall'];

            $entry['known_intervals']++;

            $entry['covered_seconds'] += $interval;

            if (!in_array(
                    $point['status'],
                    ['valid', 'scheduled_reset_recovered'],
                    true
                )) {
                $entry['uncertain_intervals']++;
            }

            unset($entry);
        }

        $total = 0.0;
        $known = 0;

        foreach ($buckets as &$entry) {

            if ($entry['rainfall'] !== null) {

                $entry['rainfall'] = round(
                    $entry['rainfall'],
                    4
                );

                $total += $entry['rainfall'];
                $known++;
            }

            $entry['coverage_percent'] = round(
                min(
                    100,
                    $entry['covered_seconds']
                        / $entry['duration_seconds'] * 100
                ),
                1
            );

            $entry['complete'] =
                $entry['covered_seconds'] >= $entry['duration_seconds']
                && $entry['uncertain_intervals'] === 0;
        }

        unset($entry);

        return [
            'resolution' => $resolution,
            'timezone' => $timezone,
            'known_total' => $known > 0
                ? round($total, 4)
                : null,
            'unallocated_rainfall' => round(
                $unallocated,
                4
            ),
            'points' => array_values($buckets),
        ];
    }
}
