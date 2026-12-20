<?php

declare(strict_types=1);

use App\Domain\Repository\DatabaseRepositoryInterface;
use App\Infrastructure\Logger\StdoutLogger;
use App\Infrastructure\Persistence\DbDatabaseRepository;
use Hyperf\Contract\StdoutLoggerInterface;

return [
    DatabaseRepositoryInterface::class => DbDatabaseRepository::class,
    StdoutLoggerInterface::class => StdoutLogger::class,
];
