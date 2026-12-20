<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Infrastructure;

use App\Infrastructure\Persistence\CassandraConnection;
use App\Infrastructure\Persistence\CassandraDatabaseRepository;
use Mockery;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CassandraDatabaseRepositoryTest extends TestCase
{
    public function testConnectionFailureMeansUnavailable(): void
    {
        $connection = Mockery::mock(CassandraConnection::class);
        $connection->allows('execute')->andThrow(new RuntimeException('Connection refused'));

        self::assertFalse((new CassandraDatabaseRepository($connection))->isAvailable());
    }

    public function testAnsweredQueryMeansAvailable(): void
    {
        $connection = Mockery::mock(CassandraConnection::class);
        $connection->allows('execute')->andReturn([]);

        self::assertTrue((new CassandraDatabaseRepository($connection))->isAvailable());
    }
}
