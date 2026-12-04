<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

class RainfallCalculator {

    private const SAMPLE_INTERVAL = 300;

    private function counter(?array $row): ?float {

        if ($row === null) {
            return null;
        }

        $value = $row['rain_yearly'] ?? null;

        if (!is_numeric($value)) {
            return null;
        }

        $value = (float) $value;

        return is_finite($value) && $value >= 0
            ? $value
            : null;
    }

    public function calculateIncrement(
        ?array $previous,
        array $current
    ): array {

        $timestamp = (int) $current['sample_slot'];

        $result = [
            'timestamp' => $timestamp,
            'rainfall' => null,
            'rain_rate' => null,
            'status' => 'unknown',
            'interval_seconds' => null,
        ];

        $rate = $current['rain_rate'] ?? null;

        if (is_numeric($rate)) {

            $rate = (float) $rate;

            if (is_finite($rate) && $rate >= 0) {
                $result['rain_rate'] = $rate;
            }
        }

        if ($previous === null) {
            $result['status'] = 'no_baseline';
            return $result;
        }

        $interval = $timestamp
            - (int) $previous['sample_slot'];

        $result['interval_seconds'] = $interval;

        if ($interval <= 0) {
            $result['status'] = 'invalid_interval';
            return $result;
        }

        $before = $this->counter($previous);
        $after = $this->counter($current);

        if ($before === null || $after === null) {
            $result['status'] = 'missing_counter';
            return $result;
        }

        $difference = round($after - $before, 4);

        if ($difference < 0) {
            $result['status'] = 'counter_reset';
            return $result;
        }

        $result['rainfall'] = $difference;

        $result['status'] =
            $interval > self::SAMPLE_INTERVAL
                ? 'recording_gap'
                : 'valid';

        return $result;
    }

    public function calculateSeries(
        array $readings,
        ?array $baseline = null
    ): array {

        $previous = $baseline;
        $points = [];

        foreach ($readings as $current) {

            $points[] = $this->calculateIncrement(
                $previous,
                $current
            );

            $previous = $current;
        }

        return $points;
    }
}
