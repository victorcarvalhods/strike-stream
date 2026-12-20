<?php

declare(strict_types=1);
use function Hyperf\Support\env;

$connection = [
    'host' => env('REDIS_HOST', 'localhost'),
    'auth' => env('REDIS_AUTH', null),
    'port' => (int) env('REDIS_PORT', 6379),
    'db' => (int) env('REDIS_DB', 0),
];

return [
    'default' => $connection + [
        'pool' => [
            'min_connections' => 1,
            'max_connections' => 10,
            'connect_timeout' => 10.0,
            'wait_timeout' => 3.0,
            'heartbeat' => -1,
            'max_idle_time' => (float) env('REDIS_MAX_IDLE_TIME', 60),
        ],
    ],
    'queue' => $connection + [
        'pool' => [
            'min_connections' => 1,
            'max_connections' => 2,
            'connect_timeout' => 10.0,
            'wait_timeout' => 3.0,
            'heartbeat' => -1,
            'max_idle_time' => (float) env('REDIS_MAX_IDLE_TIME', 60),
        ],
        'options' => [
            'read_timeout' => 10.0,
        ],
    ],
];
