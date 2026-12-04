<?php

declare(strict_types=1);

foreach ([
    'RainfallCalculator',
    'RainfallResetCalendar',
    'RainfallConfigurationSelector',
] as $class) {
    require_once __DIR__ .
        '/../lib/Service/' . $class . '.php';
}

use OCA\WeatherStation\Service\RainfallCalculator;

$calculator = new RainfallCalculator();

$from = strtotime('2024-01-01 00:00 UTC');
$to = strtotime('2025-01-01 00:00 UTC');

$config = [
    'id' => 1,
    'gateway_ip' => '192.168.1.114',
    'timezone' => 'UTC',
    'daily_reset_hour' => 0,
    'weekly_reset_day' => 0,
    'annual_reset_month' => 1,
    'first_observed' => $from,
    'last_confirmed' => $to,
];

$readings = [];

$year = 0.0;
$month = 0.0;
$week = 0.0;
$day = 0.0;

$expected = 0.0;

$baseline = [
    'sample_slot' => $from,
    'recorded_at' => $from,
    'rain_type' => 'traditional',
    'rain_rate' => 0.0,
    'rain_yearly' => 0.0,
    'rain_monthly' => 0.0,
    'rain_weekly' => 0.0,
    'rain_daily' => 0.0,
];

for (
    $timestamp = $from + 300;
    $timestamp <= $to;
    $timestamp += 300
) {

    if (gmdate('Hi', $timestamp) === '0000') {

        $day = 0.0;

        if (gmdate('w', $timestamp) === '0') {
            $week = 0.0;
        }

        if (gmdate('j', $timestamp) === '1') {

            $month = 0.0;

            if (gmdate('n', $timestamp) === '1') {
                $year = 0.0;
            }
        }
    }

    // Simulated rainfall every six hours.
    $rain = $timestamp % 21600 === 300
        ? 0.2
        : 0.0;

    $expected += $rain;

    $year += $rain;
    $month += $rain;
    $week += $rain;
    $day += $rain;

    $readings[] = [
        'sample_slot' => $timestamp,
        'recorded_at' => $timestamp,
        'rain_type' => 'traditional',
        'rain_rate' => $rain * 12,
        'rain_yearly' => round($year, 1),
        'rain_monthly' => round($month, 1),
        'rain_weekly' => round($week, 1),
        'rain_daily' => round($day, 1),
    ];
}

echo "Observations: " . count($readings) . "\n";

$start = hrtime(true);

$points = $calculator->calculateHistoricalSeries(
    $readings,
    $baseline,
    [$config]
);

$piezoReadings = [];

foreach ($readings as $reading) {

    $reading['rain_type'] = 'piezo';

    $piezoReadings[] = $reading;
}

$piezoBaseline = $baseline;
$piezoBaseline['rain_type'] = 'piezo';

$piezoPoints = $calculator->calculateHistoricalSeries(
    $piezoReadings,
    $piezoBaseline,
    [$config]
);

$elapsed = (hrtime(true) - $start) / 1e9;

$piezoTotal = array_sum(
    array_column($piezoPoints, 'rainfall')
);

echo "Combined observations: " .
    (count($points) + count($piezoPoints)) . PHP_EOL;

echo "Piezo rainfall: " .
    round($piezoTotal, 4) . " mm" . PHP_EOL;

if (
    count($piezoPoints) !== 105408
    || abs($piezoTotal - $expected) >= 0.0001
    || in_array(
        null,
        array_column($piezoPoints, 'rainfall'),
        true
    )
) {
    echo "FAIL: Piezo rainfall calculation" . PHP_EOL;
    exit(1);
}

echo "PASS: Piezo rainfall calculation" . PHP_EOL;


$total = array_sum(
    array_column($points, 'rainfall')
);

$statuses = array_count_values(
    array_column($points, 'status')
);

echo "Expected rainfall: " .
    round($expected, 4) . " mm\n";

echo "Calculated rainfall: " .
    round($total, 4) . " mm\n";

echo "Difference: " .
    round($total - $expected, 4) . " mm\n";

echo "Calculation time: " .
    round($elapsed, 3) . " seconds\n";

echo "Peak memory: " .
    round(memory_get_peak_usage(true) / 1048576, 2) .
    " MB\n";

echo "\nInterval statuses:\n";

foreach ($statuses as $status => $count) {
    echo "$status: $count\n";
}

$success =
    count($points) === 105408
    && abs($total - $expected) < 0.0001
    && count(array_filter(
        $points,
        static fn(array $point): bool =>
            $point['rainfall'] === null
    )) === 0;


require_once __DIR__ .
    '/../lib/Service/RainfallAggregator.php';

$aggregator = new \OCA\WeatherStation\Service\RainfallAggregator();


echo "\n===== Remaining uncertain intervals =====\n";

foreach ($points as $point) {

    if ($point['status'] === 'counter_recovered') {

        echo gmdate(
            'Y-m-d H:i:s',
            $point['timestamp']
        );

        echo " UTC | Rainfall: " .
            $point['rainfall'] . " mm";

        echo " | Status: " .
            $point['status'] . PHP_EOL;
    }
}

$aggregationStart = hrtime(true);

foreach ([
    'Traditional' => $points,
    'Piezo' => $piezoPoints,
] as $name => $gaugePoints) {

    $daily = $aggregator->aggregate(
        $gaugePoints,
        $from,
        $to,
        86400,
        'UTC'
    );

    $completeDays = 0;
    $incompleteDays = 0;
    $fullCoverageDays = 0;
    $uncertainIntervals = 0;
    $incorrectDays = 0;

    foreach ($daily['points'] as $entry) {

        if ($entry['complete']) {
            $completeDays++;
        } else {
            $incompleteDays++;
        }

        if ($entry['coverage_percent'] >= 100) {
            $fullCoverageDays++;
        }

        $uncertainIntervals +=
            $entry['uncertain_intervals'];

        if (
            $entry['rainfall'] === null
            || abs($entry['rainfall'] - 0.8) > 0.0001
        ) {
            $incorrectDays++;
        }
    }

    echo "\n===== $name daily aggregation =====\n";

    echo "Daily buckets: " .
        count($daily['points']) . "\n";

    echo "Aggregated rainfall: " .
        $daily['known_total'] . " mm\n";

    echo "Unallocated rainfall: " .
        $daily['unallocated_rainfall'] . " mm\n";

    echo "Complete days: $completeDays\n";
    echo "Incomplete days: $incompleteDays\n";
    echo "Full coverage days: $fullCoverageDays\n";
    echo "Uncertain intervals: $uncertainIntervals\n";
    echo "Incorrect daily totals: $incorrectDays\n";

    $aggregationPassed =
        count($daily['points']) === 366
        && $daily['known_total'] !== null
        && abs($daily['known_total'] - $expected) < 0.0001
        && $daily['unallocated_rainfall'] == 0
        && $fullCoverageDays === 366
        && $incorrectDays === 0
        && $completeDays === 363
        && $incompleteDays === 3
        && $uncertainIntervals === 3;

    echo $aggregationPassed
        ? "PASS: Daily aggregation totals\n"
        : "FAIL: Daily aggregation totals\n";

    $success = $success && $aggregationPassed;
}

$aggregationElapsed =
    (hrtime(true) - $aggregationStart) / 1e9;

echo "\nAggregation time: " .
    round($aggregationElapsed, 3) . " seconds\n";

echo "Combined processing time: " .
    round($elapsed + $aggregationElapsed, 3) .
    " seconds\n";

echo "Final peak memory: " .
    round(memory_get_peak_usage(true) / 1048576, 2) .
    " MB\n\n";

echo $success
    ? "\nPASS: Full-year rainfall benchmark\n"
    : "\nFAIL: Full-year rainfall benchmark\n";

exit($success ? 0 : 1);
