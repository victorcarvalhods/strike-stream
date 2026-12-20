<?php

declare(strict_types=1);
use function Hyperf\Support\env;

return [
    'hosts' => explode(',', env('BLITZORTUNG_HOSTS', 'wss://ws1.blitzortung.org:443/,wss://ws2.blitzortung.org:443/,wss://ws8.blitzortung.org:443/')),
    'ping_interval' => 10,
    'pong_timeout' => 30,
    'silence_timeout' => 60,
    'dedup_window' => 600,
    'reconnect_delay' => 1,
];
