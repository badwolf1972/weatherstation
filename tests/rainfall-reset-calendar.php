<?php

declare(strict_types=1);

require_once __DIR__ .
    '/../lib/Service/RainfallResetCalendar.php';

use OCA\WeatherStation\Service\RainfallResetCalendar;

$calendar = new RainfallResetCalendar();

$config = [
    'timezone' => 'Europe/London',
    'daily_reset_hour' => 0,
    'weekly_reset_day' => 0,
    'annual_reset_month' => 1,
];

$passed = 0;
$failed = 0;

function testBoundary(
    string $name,
    string $from,
    string $to,
    array $expected,
    array $configuration
): void {

    global $calendar, $passed, $failed;

    $actual = $calendar->crossedResets(
        strtotime($from),
        strtotime($to),
        $configuration
    );

    sort($actual);
    sort($expected);

    if ($actual === $expected) {

        $passed++;
        echo "PASS: $name\n";

    } else {

        $failed++;
        echo "FAIL: $name\n";
        echo "  Expected: " . json_encode($expected) . "\n";
        echo "  Received: " . json_encode($actual) . "\n";
    }
}

testBoundary(
    'Ordinary five-minute interval',
    '2026-12-04 12:00 UTC',
    '2026-12-04 12:05 UTC',
    [],
    $config
);

testBoundary(
    'Midnight daily reset',
    '2026-12-04 23:55 UTC',
    '2026-12-05 00:00 UTC',
    ['rain_daily'],
    $config
);

testBoundary(
    'Sunday weekly reset',
    '2026-12-05 23:55 UTC',
    '2026-12-06 00:00 UTC',
    ['rain_daily', 'rain_weekly'],
    $config
);

testBoundary(
    'Monthly reset',
    '2026-11-30 23:55 UTC',
    '2026-12-01 00:00 UTC',
    ['rain_daily', 'rain_monthly'],
    $config
);

testBoundary(
    'New Year on Friday',
    '2026-12-31 23:55 UTC',
    '2027-01-01 00:00 UTC',
    ['rain_daily', 'rain_monthly', 'rain_yearly'],
    $config
);

testBoundary(
    'New Year on Sunday - all counters reset',
    '2022-12-31 23:55 UTC',
    '2023-01-01 00:00 UTC',
    [
        'rain_daily',
        'rain_weekly',
        'rain_monthly',
        'rain_yearly',
    ],
    $config
);

testBoundary(
    'Boundary already passed',
    '2027-01-01 00:00 UTC',
    '2027-01-01 00:05 UTC',
    [],
    $config
);

testBoundary(
    'Leap day to March',
    '2024-02-29 23:55 UTC',
    '2024-03-01 00:00 UTC',
    ['rain_daily', 'rain_monthly'],
    $config
);

testBoundary(
    'British Summer Time midnight',
    '2026-07-14 22:55 UTC',
    '2026-07-14 23:00 UTC',
    ['rain_daily'],
    $config
);

testBoundary(
    'Spring clock transition',
    '2026-03-29 00:55 UTC',
    '2026-03-29 01:05 UTC',
    ['rain_daily'],
    $config
);

testBoundary(
    'Autumn clock transition',
    '2026-10-25 00:55 UTC',
    '2026-10-25 01:05 UTC',
    ['rain_daily'],
    $config
);

testBoundary(
    'Extended recording gap',
    '2026-12-30 12:00 UTC',
    '2027-01-04 12:00 UTC',
    [
        'rain_daily',
        'rain_weekly',
        'rain_monthly',
        'rain_yearly',
    ],
    $config
);

$custom = $config;
$custom['daily_reset_hour'] = 9;

testBoundary(
    'Custom daily reset at 09:00',
    '2026-12-04 08:55 UTC',
    '2026-12-04 09:00 UTC',
    ['rain_daily'],
    $custom
);

testBoundary(
    'Midnight with custom daily reset',
    '2026-12-04 23:55 UTC',
    '2026-12-05 00:00 UTC',
    [],
    $custom
);

$custom = $config;
$custom['weekly_reset_day'] = 1;

testBoundary(
    'Custom Monday weekly reset',
    '2026-12-06 23:55 UTC',
    '2026-12-07 00:00 UTC',
    ['rain_daily', 'rain_weekly'],
    $custom
);

$custom = $config;
$custom['annual_reset_month'] = 10;

testBoundary(
    'Custom October rainfall season',
    '2026-09-30 22:55 UTC',
    '2026-09-30 23:00 UTC',
    ['rain_daily', 'rain_monthly', 'rain_yearly'],
    $custom
);

echo "\nPassed: $passed\n";
echo "Failed: $failed\n";

exit($failed > 0 ? 1 : 0);
