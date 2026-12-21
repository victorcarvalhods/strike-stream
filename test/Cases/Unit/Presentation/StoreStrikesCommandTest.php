<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Presentation;

use App\Application\UseCase\StoreStrike;
use App\Domain\Aggregate\Strike;
use App\Domain\Factory\StrikeFactory;
use App\Domain\Factory\UuidFactory;
use App\Domain\Gateway\UuidGeneratorInterface;
use App\Domain\Repository\StrikeRepositoryInterface;
use App\Presentation\Console\Command\StoreStrikesCommand;
use DateTimeImmutable;
use Hyperf\Config\Config;
use Hyperf\Logger\LoggerFactory;
use Hyperf\Redis\Redis;
use Hyperf\Redis\RedisFactory;
use Hyperf\Redis\RedisProxy;
use HyperfTest\Support\StopLoop;
use Mockery;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use RuntimeException;

final class StoreStrikesCommandTest extends TestCase
{
    private const FIRST = '0197a3e0-0000-7000-8000-000000000001';

    private const SECOND = '0197a3e0-0000-7000-8000-000000000002';

    protected function tearDown(): void
    {
        Mockery::close();
    }

    public function testReadsPendingThenNewStrikesAndAcknowledgesAndDeletesEachOnlyAfterStoring(): void
    {
        $events = [];
        $repository = $this->repository($events);

        $redis = $this->redis($events, [
            ['1-0' => $this->fields(self::FIRST)],
            [],
            ['2-0' => $this->fields(self::SECOND)],
        ]);

        $this->consume($redis, $repository);

        self::assertSame([
            'read 0',
            'save ' . self::FIRST,
            'ackdel 1-0',
            'read 0',
            'read >',
            'save ' . self::SECOND,
            'ackdel 2-0',
            'read >',
        ], $events);
    }

    public function testStrikeIsRebuiltFromTheQueueFields(): void
    {
        $events = [];
        $repository = $this->repository($events);

        $this->consume($this->redis($events, [['1-0' => $this->fields(self::FIRST)]]), $repository);

        self::assertEquals([$this->reconstituted(self::FIRST)], $repository->saved);
    }

    public function testMessagesThatCannotBeRebuiltAreAcknowledgedDeletedAndSkipped(): void
    {
        $events = [];
        $repository = $this->repository($events);

        $this->consume($this->redis($events, [[
            '1-0' => ['strike' => 'not json'],
            '2-0' => $this->fields(self::FIRST, latitude: 91.0),
            '3-0' => $this->fields(self::SECOND),
        ], []]), $repository);

        self::assertSame([
            'read 0',
            'ackdel 1-0',
            'ackdel 2-0',
            'save ' . self::SECOND,
            'ackdel 3-0',
            'read 0',
            'read >',
        ], $events);
    }

    public function testMessageIsNeitherAcknowledgedNorDeletedWhenStoringFails(): void
    {
        $redis = $this->reads([['1-0' => $this->fields(self::FIRST)]]);
        $redis->shouldNotReceive('rawCommand');
        $failing = new class implements StrikeRepositoryInterface {
            public function save(Strike $strike): void
            {
                throw new RuntimeException('database is down');
            }
        };

        $this->expectException(RuntimeException::class);

        $this->command($redis, $failing)->handle();
    }

    private function consume(Redis $redis, StrikeRepositoryInterface $repository): void
    {
        try {
            $this->command($redis, $repository)->handle();
        } catch (StopLoop) {
        }
    }

    private function command(Redis $redis, StrikeRepositoryInterface $repository): StoreStrikesCommand
    {
        $factory = Mockery::mock(RedisFactory::class);
        $factory->shouldReceive('get')->with('queue')->andReturn($redis);

        $loggerFactory = Mockery::mock(LoggerFactory::class);
        $loggerFactory->shouldReceive('get')->andReturn(new NullLogger());

        return new StoreStrikesCommand(
            $factory,
            new Config(['strike_queue' => [
                'pool' => 'queue',
                'stream' => 'lightning-events',
                'group' => 'strike-storage',
                'consumer' => 'storage',
                'batch_size' => 100,
                'block_milliseconds' => 5000,
            ]]),
            $loggerFactory,
            $this->strikeFactory(),
            new StoreStrike($repository),
        );
    }

    private function redis(array &$events, array $batches): Redis
    {
        $redis = $this->reads($batches, $events);
        $redis->shouldReceive('rawCommand')
            ->with('XACKDEL', 'lightning-events', 'strike-storage', 'ACKED', 'IDS', 1, Mockery::type('string'))
            ->andReturnUsing(
                static function (string $command, string $stream, string $group, string $policy, string $ids, int $count, string $id) use (&$events): array {
                    $events[] = 'ackdel ' . $id;

                    return [1];
                },
            );

        return $redis;
    }

    private function reads(array $batches, array &$events = []): Redis
    {
        $redis = Mockery::mock(RedisProxy::class);
        $redis->shouldReceive('xGroup')
            ->with('CREATE', 'lightning-events', 'strike-storage', '0', true)
            ->andReturn(true);
        $redis->shouldReceive('xReadGroup')->andReturnUsing(
            static function (string $group, string $consumer, array $streams) use (&$events, &$batches): array {
                $events[] = 'read ' . $streams['lightning-events'];

                if ($batches === []) {
                    throw new StopLoop();
                }

                return ['lightning-events' => array_shift($batches)];
            },
        );

        return $redis;
    }

    private function repository(array &$events): object
    {
        return new class($events) implements StrikeRepositoryInterface {
            public array $saved = [];

            public function __construct(private array &$events)
            {
            }

            public function save(Strike $strike): void
            {
                $this->events[] = 'save ' . $strike->id->value;
                $this->saved[] = $strike;
            }
        };
    }

    private function fields(string $id, float $latitude = -23.55): array
    {
        return ['strike' => json_encode([
            'id' => $id,
            'latitude' => $latitude,
            'longitude' => -46.63,
            'occurred_at' => '2026-12-20T14:13:51.222000+00:00',
            'detections' => [['station_id' => 12, 'latitude' => -23.5, 'longitude' => -46.6, 'time_offset_ns' => 1500]],
        ])];
    }

    private function reconstituted(string $id): Strike
    {
        return $this->strikeFactory()->reconstitute(
            $id,
            -23.55,
            -46.63,
            new DateTimeImmutable('2026-12-20T14:13:51.222000+00:00'),
            [['station_id' => 12, 'latitude' => -23.5, 'longitude' => -46.6, 'time_offset_ns' => 1500]],
        );
    }

    private function strikeFactory(): StrikeFactory
    {
        return new StrikeFactory(new UuidFactory(new class implements UuidGeneratorInterface {
            public function generate(DateTimeImmutable $at): string
            {
                return '0197a3e0-0000-7000-8000-000000000000';
            }
        }));
    }
}
