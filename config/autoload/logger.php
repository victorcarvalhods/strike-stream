<?php

declare(strict_types=1);
use Monolog\Formatter\JsonFormatter;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;

$production = getenv('APP_ENV') === 'prod';

return [
    'default' => 'default',
    'channels' => [
        'default' => [
            'handler' => [
                'class' => StreamHandler::class,
                'constructor' => [
                    'stream' => 'php://stdout',
                    'level' => $production ? Level::Info : Level::Debug,
                ],
            ],
            'formatter' => $production
                ? ['class' => JsonFormatter::class, 'constructor' => []]
                : [
                    'class' => LineFormatter::class,
                    'constructor' => [
                        'format' => null,
                        'dateFormat' => 'Y-m-d H:i:s',
                        'allowInlineLineBreaks' => true,
                    ],
                ],
        ],
    ],
];
