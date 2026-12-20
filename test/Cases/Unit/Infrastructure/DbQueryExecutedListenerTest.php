<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Infrastructure;

use App\Infrastructure\Listener\DbQueryExecutedListener;
use Hyperf\Database\Connection;
use Hyperf\Database\Events\QueryExecuted;
use Hyperf\Logger\LoggerFactory;
use Mockery;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;

final class DbQueryExecutedListenerTest extends TestCase
{
    public function testQueryIsLoggedOnlyAtDebugLevel(): void
    {
        $log = new TestHandler();
        $loggerFactory = Mockery::mock(LoggerFactory::class);
        $loggerFactory->allows('get')->andReturn(new Logger('sql', [$log]));
        $connection = Mockery::mock(Connection::class);
        $connection->allows('getName')->andReturn('default');

        (new DbQueryExecutedListener($loggerFactory))->process(new QueryExecuted('select 1', [7], 0.5, $connection));

        self::assertCount(1, $log->getRecords());
        self::assertSame(Level::Debug, $log->getRecords()[0]->level);
        self::assertSame(['sql' => 'select 1', 'bindings' => [7], 'time' => 0.5], $log->getRecords()[0]->context);
    }
}
