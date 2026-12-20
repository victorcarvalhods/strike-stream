<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Presentation;

use App\Application\UseCase\CaptureStrikes;
use App\Domain\Aggregate\Strike;
use App\Domain\Factory\StrikeFactory;
use App\Domain\Factory\UuidFactory;
use App\Domain\Gateway\StrikeFeedInterface;
use App\Domain\Gateway\StrikeQueueInterface;
use App\Domain\Gateway\UuidGeneratorInterface;
use App\Presentation\Process\CaptureStrikesProcess;
use DateTimeImmutable;
use Mockery;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

final class CaptureStrikesProcessTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
    }

    public function testPushesEveryStrikeFromTheFeedInOrder(): void
    {
        $first = $this->strike('0197a3e0-0000-7000-8000-000000000001');
        $second = $this->strike('0197a3e0-0000-7000-8000-000000000002');
        $queue = $this->queue();

        $container = Mockery::mock(ContainerInterface::class);
        $container->shouldReceive('has')->andReturn(false);

        (new CaptureStrikesProcess(
            $container,
            $this->feed([$first, $second]),
            new CaptureStrikes($queue),
        ))->handle();

        self::assertSame([$first, $second], $queue->pushed);
    }

    private function strike(string $id): Strike
    {
        $uuids = new class($id) implements UuidGeneratorInterface {
            public function __construct(private readonly string $id)
            {
            }

            public function generate(): string
            {
                return $this->id;
            }
        };

        return (new StrikeFactory(new UuidFactory($uuids)))
            ->create(-23.55, -46.63, new DateTimeImmutable('2026-12-20T14:13:51.222+00:00'));
    }

    private function feed(array $strikes): StrikeFeedInterface
    {
        return new class($strikes) implements StrikeFeedInterface {
            public function __construct(private readonly array $strikes)
            {
            }

            public function strikes(): iterable
            {
                return $this->strikes;
            }
        };
    }

    private function queue(): object
    {
        return new class implements StrikeQueueInterface {
            public array $pushed = [];

            public function push(Strike $strike): void
            {
                $this->pushed[] = $strike;
            }
        };
    }
}
