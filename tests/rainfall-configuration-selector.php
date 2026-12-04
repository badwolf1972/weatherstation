<?php

declare(strict_types=1);

require_once __DIR__ .
    '/../lib/Service/RainfallConfigurationSelector.php';

use OCA\WeatherStation\Service\RainfallConfigurationSelector;

$selector = new RainfallConfigurationSelector();

$first = [
    'id' => 1,
    'gateway_ip' => '192.168.1.114',
    'timezone' => 'Europe/London',
    'daily_reset_hour' => 0,
    'weekly_reset_day' => 0,
    'annual_reset_month' => 1,
    'first_observed' => 1000,
    'last_confirmed' => 4600,
];

$second = $first;
$second['id'] = 2;
$second['daily_reset_hour'] = 9;
$second['first_observed'] = 8200;
$second['last_confirmed'] = 11800;

$third = $second;
$third['id'] = 3;
$third['gateway_ip'] = '192.168.1.115';
$third['first_observed'] = 15400;
$third['last_confirmed'] = 19000;

$history = [$first, $second, $third];

$tests = [
    ['Before first discovery', 100, 400, null],
    ['Crossing first discovery', 900, 1200, null],
    ['Inside first configuration', 1300, 1600, 1],
    ['Exact confirmed boundaries', 1000, 4600, 1],
    ['Beyond last confirmation', 4500, 4800, null],
    ['Between configurations', 5000, 5300, null],
    ['Crossing configuration change', 4300, 8500, null],
    ['Inside second configuration', 8500, 8800, 2],
    ['Crossing gateway change', 11500, 15700, null],
    ['Inside third configuration', 15700, 16000, 3],
    ['After latest confirmation', 19300, 19600, null],
    ['Invalid interval', 16000, 16000, null],
];

$passed = 0;
$failed = 0;

foreach ($tests as [$name, $from, $to, $expected]) {

    $result = $selector->select(
        $from,
        $to,
        $history
    );

    $actual = $result['id'] ?? null;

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

$overlap = $first;
$overlap['id'] = 4;

$result = $selector->select(
    1300,
    1600,
    [$first, $overlap]
);

if ($result === null) {
    $passed++;
    echo "PASS: Ambiguous overlapping configurations\n";
} else {
    $failed++;
    echo "FAIL: Ambiguous overlapping configurations\n";
}


$classifications = [
    ['Confirmed configuration', 1300, 1600, 'confirmed'],
    ['Unknown historical configuration', 100, 400, 'unknown'],
    ['Unconfirmed recent interval', 19300, 19600, 'unknown'],
    ['Configuration change detected', 4300, 8500, 'configuration_changed'],
    ['Gateway change detected', 11500, 15700, 'gateway_changed'],
    ['Multiple changes detected', 1300, 16000, 'gateway_changed'],
    ['Invalid classification interval', 16000, 16000, 'invalid_interval'],
    ['Between confirmed configurations', 5000, 5300, 'configuration_changed'],
    ['Inside gateway change gap', 13000, 13300, 'gateway_changed'],
    ['Entering configuration gap', 4500, 4800, 'configuration_changed'],
    ['Leaving configuration gap', 8100, 8400, 'configuration_changed'],
    ['Entering gateway change gap', 11700, 12000, 'gateway_changed'],
    ['Leaving gateway change gap', 15300, 15600, 'gateway_changed'],
    ['Ends at confirmed boundary', 4300, 4600, 'confirmed'],
    ['Starts at new confirmed boundary', 8200, 8500, 'confirmed'],
];

foreach ($classifications as [$name, $from, $to, $expected]) {

    $result = $selector->classify(
        $from,
        $to,
        $history
    );

    if ($result['status'] === $expected) {

        $passed++;
        echo "PASS: $name\n";

    } else {

        $failed++;
        echo "FAIL: $name\n";
        echo "  Expected: $expected\n";
        echo "  Received: " . $result['status'] . "\n";
    }
}

echo "\nPassed: $passed\n";
echo "Failed: $failed\n";

exit($failed > 0 ? 1 : 0);
