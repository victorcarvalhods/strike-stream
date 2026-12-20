<?php

declare(strict_types=1);

use App\Domain\Gateway\StrikeConsumerInterface;
use App\Domain\Gateway\StrikeFeedInterface;
use App\Domain\Gateway\StrikeQueueInterface;
use App\Domain\Gateway\UuidGeneratorInterface;
use App\Domain\Repository\DatabaseRepositoryInterface;
use App\Domain\Repository\StrikeRepositoryInterface;
use App\Infrastructure\Blitzortung\BlitzortungStrikeFeed;
use App\Infrastructure\Logger\StdoutLogger;
use App\Infrastructure\Persistence\CassandraClusterFactory;
use App\Infrastructure\Persistence\CassandraDatabaseRepository;
use App\Infrastructure\Persistence\CassandraStrikeRepository;
use App\Infrastructure\Queue\RedisStrikeQueue;
use App\Infrastructure\Uuid\RamseyUuidGenerator;
use Cassandra\Cluster;
use Hyperf\Contract\StdoutLoggerInterface;

return [
    Cluster::class => CassandraClusterFactory::class,
    DatabaseRepositoryInterface::class => CassandraDatabaseRepository::class,
    StrikeConsumerInterface::class => RedisStrikeQueue::class,
    StrikeFeedInterface::class => BlitzortungStrikeFeed::class,
    StrikeQueueInterface::class => RedisStrikeQueue::class,
    StrikeRepositoryInterface::class => CassandraStrikeRepository::class,
    StdoutLoggerInterface::class => StdoutLogger::class,
    UuidGeneratorInterface::class => RamseyUuidGenerator::class,
];
