<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

class RainfallCalculator {

    private ?RainfallResetCalendar $resetCalendar = null;

    private const SAMPLE_INTERVAL = 300;

    private const COUNTERS = [
        'rain_yearly',
        'rain_monthly',
        'rain_weekly',
        'rain_daily',
    ];

    private const AGREEMENT_TOLERANCE = 0.0001;

    private function counter(
        ?array $row,
        string $field
    ): ?float {

        $value = $row[$field] ?? null;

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
        array $current,
        ?array $configuration = null
    ): array {

        $timestamp = (int) $current['sample_slot'];

        $result = [
            'timestamp' => $timestamp,
            'rainfall' => null,
            'rain_rate' => $this->counter(
                $current,
                'rain_rate'
            ),
            'status' => 'unknown',
            'interval_seconds' => null,
        ];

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

        $increments = [];
        $resetCounters = [];
        $missingCounters = [];

        $scheduledResets = [];

        if ($configuration !== null) {

            $recordedFrom = (int) (
                $previous['recorded_at']
                ?? $previous['sample_slot']
            );

            $recordedTo = (int) (
                $current['recorded_at']
                ?? $current['sample_slot']
            );

            if ($recordedTo <= $recordedFrom) {
                $result['status'] = 'invalid_interval';
                return $result;
            }

            $calendar = $this->resetCalendar
                ??= new RainfallResetCalendar();

            $scheduledResets = $calendar->crossedResets(
                $recordedFrom,
                $recordedTo,
                $configuration
            );
        }

        foreach (self::COUNTERS as $field) {

            if (in_array($field, $scheduledResets, true)) {
                $resetCounters[] = $field;
                continue;
            }

            $before = $this->counter(
                $previous,
                $field
            );

            $after = $this->counter(
                $current,
                $field
            );

            if ($before === null || $after === null) {

                $missingCounters[] = $field;

                continue;
            }

            $difference = round(
                $after - $before,
                4
            );

            if ($difference < 0) {

                $resetCounters[] = $field;

                continue;
            }

            $increments[$field] = $difference;
        }

        if ($increments === []) {

            $result['status'] =
                $resetCounters !== []
                    ? 'counter_reset'
                    : 'missing_counter';

            return $result;
        }

        $minimum = min($increments);
        $maximum = max($increments);

        if (
            round($maximum - $minimum, 4)
                > self::AGREEMENT_TOLERANCE
        ) {

            $result['status'] =
                'counter_disagreement';

            return $result;
        }

        $yearlyAvailable = array_key_exists(
            'rain_yearly',
            $increments
        );

        // Require corroboration when recovering
        // rainfall without the primary counter.
        if (
            !$yearlyAvailable
            && count($increments) < 2
            && !(
                $configuration !== null
                && count($scheduledResets) === 3
                && count($increments) === 1
            )
        ) {

            $result['status'] =
                'insufficient_corroboration';

            return $result;
        }

        $result['rainfall'] = $yearlyAvailable
            ? $increments['rain_yearly']
            : reset($increments);

        $reliableScheduledRecovery =
            $configuration !== null
            && $scheduledResets !== []
            && $interval === self::SAMPLE_INTERVAL
            && count($increments) >= 2
            && $missingCounters === []
            && array_diff(
                $resetCounters,
                $scheduledResets
            ) === [];

        if ($reliableScheduledRecovery) {

            $result['status'] =
                'scheduled_reset_recovered';

        } elseif (
            !$yearlyAvailable
            || $resetCounters !== []
        ) {

            $result['status'] =
                'counter_recovered';

        } elseif (
            $interval > self::SAMPLE_INTERVAL
        ) {

            $result['status'] =
                'recording_gap';

        } elseif (count($increments) < 2) {

            $result['status'] =
                'uncorroborated_counter';

        } else {

            $result['status'] = 'valid';
        }

        return $result;
    }

    public function calculateHistoricalSeries(
        array $readings,
        ?array $baseline,
        array $configurations
    ): array {

        $selector = new RainfallConfigurationSelector();

        $previous = $baseline;
        $points = [];

        foreach ($readings as $current) {

            $configuration = null;
            $status = 'unknown';

            if ($previous !== null) {

                $from = (int) (
                    $previous['recorded_at']
                    ?? $previous['sample_slot']
                );

                $to = (int) (
                    $current['recorded_at']
                    ?? $current['sample_slot']
                );

                $selection = $selector->classify(
                    $from,
                    $to,
                    $configurations
                );

                $status = $selection['status'];
                $configuration = $selection['configuration'];
            }

            $point = $this->calculateIncrement(
                $previous,
                $current,
                $configuration
            );

            if (in_array(
                $status,
                [
                    'gateway_changed',
                    'configuration_changed',
                    'invalid_interval',
                ],
                true
            )) {

                $point['rainfall'] = null;
                $point['status'] = $status;
            }

            $points[] = $point;
            $previous = $current;
        }

        return $points;
    }

    public function calculateSeries(
        array $readings,
        ?array $baseline = null,
        ?array $configuration = null
    ): array {

        $previous = $baseline;
        $points = [];

        foreach ($readings as $current) {

            $points[] = $this->calculateIncrement(
                $previous,
                $current,
                $configuration
            );

            $previous = $current;
        }

        return $points;
    }
}
