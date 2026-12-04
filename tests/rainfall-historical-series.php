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

$passed = 0;
$failed = 0;

function reading(
    int $timestamp,
    float $year,
    float $month,
    float $week,
    float $day
): array {

    return [
        'sample_slot' => $timestamp,
        'recorded_at' => $timestamp,
        'rain_type' => 'traditional',
        'rain_rate' => 0.0,
        'rain_yearly' => $year,
        'rain_monthly' => $month,
        'rain_weekly' => $week,
        'rain_daily' => $day,
    ];
}

function check(
    string $name,
    array $point,
    ?float $expected,
    string $status
): void {

    global $passed, $failed;

    $actual = $point['rainfall'];

    $matches = $expected === null
        ? $actual === null
        : $actual !== null
            && abs($actual - $expected) < 0.0001;

    if ($matches && $point['status'] === $status) {

        $passed++;
        echo "PASS: $name\n";

    } else {

        $failed++;
        echo "FAIL: $name\n";

        echo "  Expected: " .
            json_encode([$expected, $status]) . "\n";

        echo "  Received: " .
            json_encode([
                $actual,
                $point['status'],
            ]) . "\n";
    }
}

$t = strtotime('2026-12-31 23:55 UTC');

$config = [
    'id' => 1,
    'gateway_ip' => '192.168.1.114',
    'timezone' => 'Europe/London',
    'daily_reset_hour' => 0,
    'weekly_reset_day' => 0,
    'annual_reset_month' => 1,
    'first_observed' => $t - 3600,
    'last_confirmed' => $t + 3600,
];

$baseline = reading(
    $t, 650.0, 80.0, 12.4, 4.6
);

$readings = [
    reading($t + 300, 0.2, 0.2, 12.8, 0.2),
    reading($t + 600, 0.5, 0.5, 13.1, 0.5),
    reading($t + 900, 0.5, 0.5, 13.1, 0.5),
];

$points = $calculator->calculateHistoricalSeries(
    $readings,
    $baseline,
    [$config]
);

check(
    'Historical New Year recovery',
    $points[0],
    0.4,
    'counter_recovered'
);

check(
    'Normal accumulation following reset',
    $points[1],
    0.3,
    'valid'
);

check(
    'Dry interval following reset',
    $points[2],
    0.0,
    'valid'
);

$total = array_sum(
    array_column($points, 'rainfall')
);

if (abs($total - 0.7) < 0.0001) {
    $passed++;
    echo "PASS: No double counting across reset\n";
} else {
    $failed++;
    echo "FAIL: Incorrect accumulated rainfall\n";
}

$points = $calculator->calculateHistoricalSeries(
    $readings,
    null,
    [$config]
);

check(
    'Historical series without baseline',
    $points[0],
    null,
    'no_baseline'
);

$points = $calculator->calculateHistoricalSeries(
    $readings,
    $baseline,
    []
);

check(
    'Historical recovery without configuration',
    $points[0],
    null,
    'insufficient_corroboration'
);

$first = $config;
$first['last_confirmed'] = $t;

$second = $config;
$second['id'] = 2;
$second['first_observed'] = $t + 600;
$second['daily_reset_hour'] = 9;

$points = $calculator->calculateHistoricalSeries(
    $readings,
    $baseline,
    [$first, $second]
);

check(
    'Entering configuration transition',
    $points[0],
    null,
    'configuration_changed'
);

check(
    'Leaving configuration transition',
    $points[1],
    null,
    'configuration_changed'
);

check(
    'Normal calculation after configuration change',
    $points[2],
    0.0,
    'valid'
);

$second['gateway_ip'] = '192.168.1.115';

$points = $calculator->calculateHistoricalSeries(
    $readings,
    $baseline,
    [$first, $second]
);

check(
    'Entering gateway replacement interval',
    $points[0],
    null,
    'gateway_changed'
);

check(
    'Leaving gateway replacement interval',
    $points[1],
    null,
    'gateway_changed'
);

check(
    'Normal calculation after gateway replacement',
    $points[2],
    0.0,
    'valid'
);

$points = $calculator->calculateHistoricalSeries(
    [],
    $baseline,
    [$config]
);

if ($points === []) {
    $passed++;
    echo "PASS: Empty historical series\n";
} else {
    $failed++;
    echo "FAIL: Empty historical series\n";
}

echo "\nPassed: $passed\n";
echo "Failed: $failed\n";

exit($failed > 0 ? 1 : 0);
