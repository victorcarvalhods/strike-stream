<?php

declare(strict_types=1);
use App\Presentation\Http\Exception\Handler\AppExceptionHandler;
use App\Presentation\Http\Exception\Handler\InvalidCoordinatesHandler;
use App\Presentation\Http\Exception\Handler\ValidationExceptionHandler;

return [
    'handler' => [
        'http' => [
            InvalidCoordinatesHandler::class,
            ValidationExceptionHandler::class,
            AppExceptionHandler::class,
        ],
    ],
];
