<?php

declare(strict_types=1);

require_once __DIR__ .
    '/../lib/Service/RainfallResetCalendar.php';

require_once __DIR__ .
    '/ReferenceRainfallResetCalendar.php';

use OCA\WeatherStation\Service\RainfallResetCalendar;
use OCA\WeatherStation\Service\ReferenceRainfallResetCalendar;

$reference = new ReferenceRainfallResetCalendar();
$calendar = new RainfallResetCalendar();

$configurations = [
    ['UTC', 0, 0, 1],
    ['Europe/London', 0, 0, 1],
    ['Europe/London', 9, 1, 10],
    ['America/New_York', 2, 0, 1],
    ['Australia/Lord_Howe', 2, 1, 7],
    ['Asia/Kathmandu', 6, 6, 4],
];

$start = strtotime('2024-01-01 00:00:00 UTC');
$end = strtotime('2025-01-01 00:00:00 UTC');

$checked = 0;
$failed = 0;

function compareInterval(
    int $from,
    int $to,
    array $configuration
): void {

    global $reference, $calendar, $checked, $failed;

    $expected = $reference->crossedResets(
        $from,
        $to,
        $configuration
    );

    $actual = $calendar->crossedResets(
        $from,
        $to,
        $configuration
    );

    $checked++;

    if ($expected !== $actual) {

        $failed++;

        if ($failed <= 10) {
            echo "FAIL: " . gmdate('c', $from)
                . " to " . gmdate('c', $to) . PHP_EOL;

            echo json_encode([
                'configuration' => $configuration,
                'expected' => $expected,
                'actual' => $actual,
            ], JSON_PRETTY_PRINT) . PHP_EOL;
        }
    }
}

$started = hrtime(true);

foreach ($configurations as [$zone, $hour, $weekday, $month]) {

    $configuration = [
        'timezone' => $zone,
        'daily_reset_hour' => $hour,
        'weekly_reset_day' => $weekday,
        'annual_reset_month' => $month,
    ];

    $before = $failed;

    for ($from = $start; $from < $end; $from += 300) {

        compareInterval(
            $from,
            $from + 300,
            $configuration
        );

        // Also test extended recording gaps.
        if (($from - $start) % 86400 === 0) {

            foreach ([600, 3600, 86400, 259200] as $gap) {

                compareInterval(
                    $from,
                    $from + $gap,
                    $configuration
                );
            }
        }
    }

    echo ($failed === $before ? 'PASS: ' : 'FAIL: ')
        . "$zone | Reset hour $hour"
        . " | Weekday $weekday"
        . " | Annual month $month"
        . PHP_EOL;
}

echo PHP_EOL;
echo "Intervals checked: $checked\n";
echo "Differences: $failed\n";
echo "Execution time: "
    . round((hrtime(true) - $started) / 1e9, 3)
    . " seconds\n";

exit($failed > 0 ? 1 : 0);
