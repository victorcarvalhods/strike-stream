<?php

declare(strict_types=1);
use App\Infrastructure\Listener\DbQueryExecutedListener;
use App\Infrastructure\Listener\ResumeExitCoordinatorListener;
use Hyperf\ExceptionHandler\Listener\ErrorExceptionHandler;

return [
    ErrorExceptionHandler::class,
    DbQueryExecutedListener::class,
    ResumeExitCoordinatorListener::class,
];
