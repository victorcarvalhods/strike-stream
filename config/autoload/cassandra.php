<?php

declare(strict_types=1);
use function Hyperf\Support\env;

return [
    'hosts' => array_map('trim', explode(',', env('CASSANDRA_HOSTS', 'cassandra'))),
    'port' => (int) env('CASSANDRA_PORT', 9042),
    'keyspace' => env('CASSANDRA_KEYSPACE', 'strike_stream'),
    'username' => env('CASSANDRA_USERNAME', ''),
    'password' => env('CASSANDRA_PASSWORD', ''),
    'connect_timeout' => 2.0,
    'request_timeout' => 2.0,
];
