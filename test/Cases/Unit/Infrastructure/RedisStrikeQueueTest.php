<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Infrastructure;

use App\Domain\Aggregate\Strike;
use App\Domain\Factory\StrikeFactory;
use App\Domain\Factory\UuidFactory;
use App\Domain\Gateway\UuidGeneratorInterface;
use App\Infrastructure\Queue\RedisStrikeQueue;
use DateTimeImmutable;
use Hyperf\Config\Config;
use Hyperf\Redis\Redis;
use Hyperf\Redis\RedisFactory;
use Hyperf\Redis\RedisProxy;
use Mockery;
use PHPUnit\Framework\TestCase;

final class RedisStrikeQueueTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
    }

    public function testPushPublishesTheStrikeWithinTheStreamMaxLength(): void
    {
        $strike = $this->strike();
        $redis = Mockery::mock(RedisProxy::class);
        $payload = null;
        $redis->shouldReceive('xAdd')
            ->once()
            ->with('lightning-events', '*', Mockery::type('array'), 100000, true)
            ->andReturnUsing(static function (string $stream, string $id, array $fields) use (&$payload): string {
                $payload = json_decode($fields['strike'], true);

                return '1-0';
            });

        $this->queue($redis)->push($strike);

        self::assertSame('0197a3e0-0000-7000-8000-000000000001', $payload['id']);
        self::assertSame('2026-12-20T14:13:51.222000+00:00', $payload['occurred_at']);
        self::assertSame(12, $payload['detections'][0]['station_id']);
        self::assertSame(1500, $payload['detections'][0]['time_offset_ns']);
    }

    private function queue(Redis $redis): RedisStrikeQueue
    {
        $factory = Mockery::mock(RedisFactory::class);
        $factory->shouldReceive('get')->with('queue')->andReturn($redis);

        return new RedisStrikeQueue($factory, new Config(['strike_queue' => [
            'pool' => 'queue',
            'stream' => 'lightning-events',
            'max_length' => 100000,
        ]]));
    }

    private function strike(): Strike
    {
        return (new StrikeFactory(new UuidFactory(new class implements UuidGeneratorInterface {
            public function generate(DateTimeImmutable $at): string
            {
                return '0197a3e0-0000-7000-8000-000000000001';
            }
        })))->create(
            -23.55,
            -46.63,
            new DateTimeImmutable('2026-12-20T14:13:51.222+00:00'),
            [['station_id' => 12, 'latitude' => -23.5, 'longitude' => -46.6, 'time_offset_ns' => 1500]],
        );
    }
}
