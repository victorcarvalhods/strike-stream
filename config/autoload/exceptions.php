<?php

declare(strict_types=1);
use App\Presentation\Http\Exception\Handler\AppExceptionHandler;

return [
    'handler' => [
        'http' => [
            AppExceptionHandler::class,
        ],
    ],
];
