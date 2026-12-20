<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Infrastructure;

use App\Infrastructure\Persistence\DbDatabaseRepository;
use Hyperf\DbConnection\Db;
use Mockery;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DbDatabaseRepositoryTest extends TestCase
{
    public function testConnectionFailureMeansUnavailable(): void
    {
        $db = Mockery::mock(Db::class);
        $db->allows('select')->andThrow(new RuntimeException('Connection refused'));

        self::assertFalse((new DbDatabaseRepository($db))->isAvailable());
    }
}
