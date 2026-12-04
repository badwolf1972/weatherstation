<?php

declare(strict_types=1);

return [
    'routes' => [
        ['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],

        ['name' => 'weather#live', 'url' => '/api/live', 'verb' => 'GET'],
        ['name' => 'weather#gateway', 'url' => '/api/gateway', 'verb' => 'GET'],
        ['name' => 'weather#sensors', 'url' => '/api/sensors', 'verb' => 'GET'],

        ['name' => 'configuration#index', 'url' => '/api/configuration', 'verb' => 'GET'],
        ['name' => 'configuration#save', 'url' => '/api/configuration', 'verb' => 'POST'],
        ['name' => 'configuration#test', 'url' => '/api/configuration/test', 'verb' => 'POST'],

        ['name' => 'history#index', 'url' => '/api/history', 'verb' => 'GET'],
        ['name' => 'history#sensors', 'url' => '/api/history/sensors', 'verb' => 'GET'],

        ['name' => 'rainfallHistory#index', 'url' => '/api/rainfall/history', 'verb' => 'GET'],

        ['name' => 'reports#daily', 'url' => '/api/reports/daily', 'verb' => 'GET'],
        ['name' => 'reports#monthly', 'url' => '/api/reports/monthly', 'verb' => 'GET'],
        ['name' => 'reports#seasonal', 'url' => '/api/reports/seasonal', 'verb' => 'GET'],
        ['name' => 'reports#annual', 'url' => '/api/reports/annual', 'verb' => 'GET'],
    ],
];
