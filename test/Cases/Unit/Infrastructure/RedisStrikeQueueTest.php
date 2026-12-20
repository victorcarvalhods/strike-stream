<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Infrastructure;

use App\Domain\Aggregate\Strike;
use App\Domain\Factory\StrikeFactory;
use App\Domain\Factory\UuidFactory;
use App\Domain\Gateway\UuidGeneratorInterface;
use App\Infrastructure\Queue\RedisStrikeQueue;
use DateTimeImmutable;
use Hyperf\Process\ProcessManager;
use Hyperf\Redis\Redis;
use Mockery;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class RedisStrikeQueueTest extends TestCase
{
    private const STREAM = 'lightning-events';

    private const GROUP = 'strike-storage';

    protected function setUp(): void
    {
        ProcessManager::setRunning(true);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        ProcessManager::setRunning(false);
    }

    public function testStrikeIsConsumedAsItWasPushedAndAcknowledgedAfterTheHandler(): void
    {
        $strike = $this->strike();
        $redis = Mockery::mock(Redis::class);
        $stored = null;
        $this->expectPush($redis, $stored);
        $queue = new RedisStrikeQueue($redis, $this->factory());
        $queue->push($strike);

        $redis->shouldReceive('xGroup')->once()->with('CREATE', self::STREAM, self::GROUP, '0', true)->andReturn(true);
        $this->deliver($redis, ['1-0' => ['strike' => $stored]]);
        $redis->shouldReceive('xAck')->once()->with(self::STREAM, self::GROUP, ['1-0'])->andReturn(1);

        $received = [];
        $queue->consume(static function (Strike $consumed) use (&$received): void {
            $received[] = $consumed;
        });

        self::assertEquals([$strike], $received);
    }

    public function testMessageIsNotAcknowledgedWhenTheHandlerFails(): void
    {
        $redis = Mockery::mock(Redis::class);
        $stored = null;
        $this->expectPush($redis, $stored);
        $queue = new RedisStrikeQueue($redis, $this->factory());
        $queue->push($this->strike());

        $redis->shouldReceive('xGroup')->andReturn(true);
        $this->deliver($redis, ['1-0' => ['strike' => $stored]]);
        $redis->shouldNotReceive('xAck');

        $this->expectException(RuntimeException::class);

        $queue->consume(static function (): void {
            throw new RuntimeException('storage is down');
        });
    }

    private function expectPush(Redis $redis, ?string &$stored): void
    {
        $redis->shouldReceive('xAdd')
            ->once()
            ->with(self::STREAM, '*', Mockery::type('array'), 100000, true)
            ->andReturnUsing(static function (string $stream, string $id, array $values) use (&$stored): string {
                $stored = $values['strike'];

                return '1-0';
            });
    }

    private function deliver(Redis $redis, array ...$batches): void
    {
        $redis->shouldReceive('xReadGroup')->andReturnUsing(
            static function () use (&$batches): array {
                if ($batches === []) {
                    ProcessManager::setRunning(false);

                    return [self::STREAM => []];
                }

                return [self::STREAM => array_shift($batches)];
            },
        );
    }

    private function strike(): Strike
    {
        return $this->factory()->create(
            -23.55,
            -46.63,
            new DateTimeImmutable('2026-12-20T14:13:51.222+00:00'),
            [['station_id' => 12, 'latitude' => -23.5, 'longitude' => -46.6, 'time_offset_ns' => 1500]],
        );
    }

    private function factory(): StrikeFactory
    {
        return new StrikeFactory(new UuidFactory(new class implements UuidGeneratorInterface {
            public function generate(): string
            {
                return '0197a3e0-0000-7000-8000-000000000001';
            }
        }));
    }
}
