<?php

declare(strict_types=1);
return [
    'generator' => [
        'aspect' => [
            'namespace' => 'App\Infrastructure\Aspect',
        ],
        'command' => [
            'namespace' => 'App\Presentation\Console\Command',
        ],
        'controller' => [
            'namespace' => 'App\Presentation\Http\Controller',
        ],
        'job' => [
            'namespace' => 'App\Infrastructure\Job',
        ],
        'listener' => [
            'namespace' => 'App\Infrastructure\Listener',
        ],
        'middleware' => [
            'namespace' => 'App\Presentation\Http\Middleware',
        ],
        'Process' => [
            'namespace' => 'App\Presentation\Process',
        ],
    ],
];
