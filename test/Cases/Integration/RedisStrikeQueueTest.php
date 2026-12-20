<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Integration;

use App\Application\UseCase\StoreStrike;
use App\Domain\Aggregate\Strike;
use App\Domain\Factory\StrikeFactory;
use App\Domain\Gateway\StrikeQueueInterface;
use App\Domain\Repository\StrikeRepositoryInterface;
use App\Presentation\Console\Command\StoreStrikesCommand;
use DateTimeImmutable;
use Hyperf\Context\ApplicationContext;
use Hyperf\Contract\ConfigInterface;
use Hyperf\Logger\LoggerFactory;
use Hyperf\Redis\Redis;
use Hyperf\Redis\RedisFactory;
use HyperfTest\Support\StopLoop;
use PHPUnit\Framework\TestCase;

final class RedisStrikeQueueTest extends TestCase
{
    private const STREAM = 'lightning-events';

    private Redis $redis;

    protected function setUp(): void
    {
        $this->redis = ApplicationContext::getContainer()->get(RedisFactory::class)->get('queue');
        $this->redis->del(self::STREAM);
    }

    public function testStoredStrikeLeavesTheStreamAndTheFailedOneStaysPending(): void
    {
        $first = $this->push(-23.55, -46.63, '2026-12-20T14:13:51.222+00:00');
        $second = $this->push(10.0, 20.0, '2026-12-20T14:13:52.222+00:00');
        $repository = $this->repository(storedBeforeStop: 1);

        $this->consume($repository);

        self::assertEquals([$first], $repository->saved);
        self::assertEquals($second, $repository->attempts[1]);
        [$pending] = $this->redis->xPending(self::STREAM, 'strike-storage');
        self::assertSame(1, $pending);
        self::assertSame(1, $this->redis->xLen(self::STREAM));
    }

    public function testPendingStrikeIsDeliveredAgainWhenTheStoreStartsAgain(): void
    {
        $this->push(-23.55, -46.63, '2026-12-20T14:13:51.222+00:00');
        $second = $this->push(10.0, 20.0, '2026-12-20T14:13:52.222+00:00');
        $this->consume($this->repository(storedBeforeStop: 1));
        $repository = $this->repository(storedBeforeStop: 0);

        $this->consume($repository);

        self::assertEquals([$second], $repository->attempts);
        self::assertSame([], $repository->saved);
        [$pending] = $this->redis->xPending(self::STREAM, 'strike-storage');
        self::assertSame(1, $pending);
    }

    public function testPendingEntryTrimmedFromTheStreamIsAcknowledgedAndTheNextStrikeIsStored(): void
    {
        $this->redis->xGroup('CREATE', self::STREAM, 'strike-storage', '0', true);
        $this->push(-23.55, -46.63, '2026-12-20T14:13:51.222+00:00');
        $this->redis->xReadGroup('strike-storage', 'storage', [self::STREAM => '>'], 1);
        $this->redis->xTrim(self::STREAM, '0');
        $next = $this->push(10.0, 20.0, '2026-12-20T14:13:52.222+00:00');
        $this->push(11.0, 21.0, '2026-12-20T14:13:53.222+00:00');
        $repository = $this->repository(storedBeforeStop: 1);

        $this->consume($repository);

        self::assertEquals([$next], $repository->saved);
        [$pending] = $this->redis->xPending(self::STREAM, 'strike-storage');
        self::assertSame(1, $pending);
        self::assertSame(1, $this->redis->xLen(self::STREAM));
    }

    private function push(float $latitude, float $longitude, string $occurredAt): Strike
    {
        $container = ApplicationContext::getContainer();
        $strike = $container->get(StrikeFactory::class)->create(
            $latitude,
            $longitude,
            new DateTimeImmutable($occurredAt),
            [['station_id' => 12, 'latitude' => -23.5, 'longitude' => -46.6, 'time_offset_ns' => 1500]],
        );
        $container->get(StrikeQueueInterface::class)->push($strike);

        return $strike;
    }

    private function consume(StrikeRepositoryInterface $repository): void
    {
        $container = ApplicationContext::getContainer();
        $command = new StoreStrikesCommand(
            $container->get(RedisFactory::class),
            $container->get(ConfigInterface::class),
            $container->get(LoggerFactory::class),
            $container->get(StrikeFactory::class),
            new StoreStrike($repository),
        );

        try {
            $command->handle();
        } catch (StopLoop) {
        }
    }

    private function repository(int $storedBeforeStop): object
    {
        return new class($storedBeforeStop) implements StrikeRepositoryInterface {
            public array $attempts = [];

            public array $saved = [];

            public function __construct(private readonly int $storedBeforeStop)
            {
            }

            public function save(Strike $strike): void
            {
                $this->attempts[] = $strike;

                if (count($this->saved) === $this->storedBeforeStop) {
                    throw new StopLoop();
                }

                $this->saved[] = $strike;
            }
        };
    }
}
