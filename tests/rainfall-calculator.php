<?php

declare(strict_types=1);

require_once __DIR__ .
    '/../lib/Service/RainfallCalculator.php';

require_once __DIR__ .
    '/../lib/Service/RainfallResetCalendar.php';

use OCA\WeatherStation\Service\RainfallCalculator;

$calculator = new RainfallCalculator();

$passed = 0;
$failed = 0;

function reading(
    int $timestamp,
    ?float $year,
    ?float $month,
    ?float $week,
    ?float $day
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
    array $result,
    ?float $expected,
    string $status
): void {

    global $passed, $failed;

    $actual = $result['rainfall'];

    $rainfallMatches = $expected === null
        ? $actual === null
        : (
            is_numeric($actual)
            && abs($actual - $expected) < 0.0001
        );

    if (
        $rainfallMatches
        && $result['status'] === $status
    ) {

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
                $result['status'],
            ]) . "\n";
    }
}

$t = strtotime('2026-12-04 12:00:00 UTC');

$before = reading(
    $t,
    350.0,
    20.0,
    10.0,
    2.0
);

check(
    'Normal rainfall accumulation',
    $calculator->calculateIncrement(
        $before,
        reading($t + 300, 350.4, 20.4, 10.4, 2.4)
    ),
    0.4,
    'valid'
);

check(
    'No rainfall',
    $calculator->calculateIncrement(
        $before,
        reading($t + 300, 350.0, 20.0, 10.0, 2.0)
    ),
    0.0,
    'valid'
);

check(
    'Missing baseline',
    $calculator->calculateIncrement(null, $before),
    null,
    'no_baseline'
);

check(
    'Duplicate timestamp',
    $calculator->calculateIncrement($before, $before),
    null,
    'invalid_interval'
);

check(
    'Recording gap with agreeing counters',
    $calculator->calculateIncrement(
        $before,
        reading($t + 900, 351.2, 21.2, 11.2, 3.2)
    ),
    1.2,
    'recording_gap'
);

check(
    'Yearly counter reset with corroborating counters',
    $calculator->calculateIncrement(
        $before,
        reading($t + 300, 0.4, 20.4, 10.4, 2.4)
    ),
    0.4,
    'counter_recovered'
);

check(
    'Missing yearly counter with corroborating counters',
    $calculator->calculateIncrement(
        $before,
        reading($t + 300, null, 20.4, 10.4, 2.4)
    ),
    0.4,
    'counter_recovered'
);

check(
    'All counters reset',
    $calculator->calculateIncrement(
        $before,
        reading($t + 300, 0.1, 0.1, 0.1, 0.1)
    ),
    null,
    'counter_reset'
);

check(
    'Contradictory counter increments',
    $calculator->calculateIncrement(
        $before,
        reading($t + 300, 350.4, 21.2, 10.8, 2.1)
    ),
    null,
    'counter_disagreement'
);

check(
    'All current counters missing',
    $calculator->calculateIncrement(
        $before,
        reading($t + 300, null, null, null, null)
    ),
    null,
    'missing_counter'
);


$config = [
    'timezone' => 'Europe/London',
    'daily_reset_hour' => 0,
    'weekly_reset_day' => 0,
    'annual_reset_month' => 1,
];

$t = strtotime('2026-12-31 23:55 UTC');

check(
    'New Year recovery using continuous weekly counter',
    $calculator->calculateIncrement(
        reading($t, 650.0, 80.0, 12.4, 4.6),
        reading($t + 300, 0.2, 0.2, 12.8, 0.2),
        $config
    ),
    0.4,
    'counter_recovered'
);

check(
    'New Year reset with increasing yearly counter',
    $calculator->calculateIncrement(
        reading($t, 0.2, 0.2, 0.1, 0.2),
        reading($t + 300, 0.5, 0.5, 0.6, 0.5),
        $config
    ),
    0.5,
    'counter_recovered'
);

$t = strtotime('2022-12-31 23:55 UTC');

check(
    'Simultaneous scheduled reset of all counters',
    $calculator->calculateIncrement(
        reading($t, 500.0, 30.0, 10.0, 2.0),
        reading($t + 300, 0.2, 0.2, 0.2, 0.2),
        $config
    ),
    null,
    'counter_reset'
);

$t = strtotime('2026-12-04 23:55 UTC');

check(
    'Daily reset without yearly reset',
    $calculator->calculateIncrement(
        reading($t, 350.0, 20.0, 10.0, 2.0),
        reading($t + 300, 350.4, 20.4, 10.4, 0.1),
        $config
    ),
    0.4,
    'scheduled_reset_recovered'
);

check(
    'Daily reset with increasing daily counter',
    $calculator->calculateIncrement(
        reading($t, 350.0, 20.0, 10.0, 0.1),
        reading($t + 300, 350.4, 20.4, 10.4, 0.3),
        $config
    ),
    0.4,
    'scheduled_reset_recovered'
);

$before = reading($t, 350.0, 20.0, 10.0, 2.0);
$after = reading($t + 300, 350.4, 20.4, 10.4, 0.1);

$before['recorded_at'] = $t + 2;
$after['recorded_at'] = $t + 302;

check(
    'Reset detection using actual recording timestamps',
    $calculator->calculateIncrement(
        $before,
        $after,
        $config
    ),
    0.4,
    'scheduled_reset_recovered'
);


$t = strtotime('2026-12-04 12:00:00 UTC');

check(
    'Yearly counter alone without corroboration',
    $calculator->calculateIncrement(
        reading($t, 350.0, null, null, null),
        reading($t + 300, 350.4, null, null, null)
    ),
    0.4,
    'uncorroborated_counter'
);

check(
    'Yearly counter with one agreeing secondary counter',
    $calculator->calculateIncrement(
        reading($t, 350.0, 20.0, null, null),
        reading($t + 300, 350.4, 20.4, null, null)
    ),
    0.4,
    'valid'
);

check(
    'Yearly counter alone during recording gap',
    $calculator->calculateIncrement(
        reading($t, 350.0, null, null, null),
        reading($t + 900, 351.2, null, null, null)
    ),
    1.2,
    'recording_gap'
);

echo "\n";
echo "Passed: $passed\n";
echo "Failed: $failed\n";

exit($failed > 0 ? 1 : 0);
