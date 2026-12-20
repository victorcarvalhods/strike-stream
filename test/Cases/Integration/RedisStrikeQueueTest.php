<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Integration;

use App\Domain\Aggregate\Strike;
use App\Domain\Factory\StrikeFactory;
use App\Domain\Gateway\StrikeConsumerInterface;
use App\Domain\Gateway\StrikeQueueInterface;
use DateTimeImmutable;
use Hyperf\Context\ApplicationContext;
use Hyperf\Process\ProcessManager;
use Hyperf\Redis\Redis;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class RedisStrikeQueueTest extends TestCase
{
    private const STREAM = 'lightning-events';

    private const GROUP = 'strike-storage';

    private Redis $redis;

    protected function setUp(): void
    {
        $container = ApplicationContext::getContainer();
        $this->redis = $container->get(Redis::class);
        $this->redis->del(self::STREAM);
        ProcessManager::setRunning(true);
    }

    protected function tearDown(): void
    {
        ProcessManager::setRunning(false);
    }

    public function testPushedStrikeIsConsumedOnceAndLeavesNoPendingMessage(): void
    {
        $container = ApplicationContext::getContainer();
        $strike = $container->get(StrikeFactory::class)->create(
            -23.55,
            -46.63,
            new DateTimeImmutable('2026-12-20T14:13:51.222+00:00'),
            [['station_id' => 12, 'latitude' => -23.5, 'longitude' => -46.6, 'time_offset_ns' => 1500]],
        );
        $container->get(StrikeQueueInterface::class)->push($strike);

        $received = [];
        $container->get(StrikeConsumerInterface::class)->consume(
            static function (Strike $consumed) use (&$received): void {
                $received[] = $consumed;
                ProcessManager::setRunning(false);
            },
        );

        self::assertEquals([$strike], $received);
        [$pending] = $this->redis->xPending(self::STREAM, self::GROUP);
        self::assertSame(0, $pending);
    }

    public function testMessageWhoseHandlerFailedIsDeliveredAgainOnRestart(): void
    {
        $container = ApplicationContext::getContainer();
        $strike = $container->get(StrikeFactory::class)->create(
            10.0,
            20.0,
            new DateTimeImmutable('2026-12-20T14:13:51.222+00:00'),
        );
        $container->get(StrikeQueueInterface::class)->push($strike);
        $consumer = $container->get(StrikeConsumerInterface::class);

        try {
            $consumer->consume(static function (): void {
                throw new RuntimeException('storage is down');
            });
        } catch (RuntimeException) {
        }

        $received = [];
        $consumer->consume(static function (Strike $consumed) use (&$received): void {
            $received[] = $consumed;
            ProcessManager::setRunning(false);
        });

        self::assertEquals([$strike], $received);
    }
}
