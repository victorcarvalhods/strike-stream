<?php

declare(strict_types=1);

use App\Domain\Repository\DatabaseRepositoryInterface;
use App\Infrastructure\Logger\StdoutLogger;
use App\Infrastructure\Persistence\CassandraClusterFactory;
use App\Infrastructure\Persistence\CassandraDatabaseRepository;
use Cassandra\Cluster;
use Hyperf\Contract\StdoutLoggerInterface;

return [
    Cluster::class => CassandraClusterFactory::class,
    DatabaseRepositoryInterface::class => CassandraDatabaseRepository::class,
    StdoutLoggerInterface::class => StdoutLogger::class,
];
