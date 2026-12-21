<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Presentation;

use App\Application\UseCase\CaptureStrike;
use App\Domain\Aggregate\Strike;
use App\Domain\Factory\StrikeFactory;
use App\Domain\Factory\UuidFactory;
use App\Domain\Gateway\StrikeFeedInterface;
use App\Domain\Gateway\StrikeQueueInterface;
use App\Domain\Gateway\UuidGeneratorInterface;
use App\Presentation\Console\Command\CaptureStrikesCommand;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class CaptureStrikesCommandTest extends TestCase
{
    public function testPushesEveryStrikeOfTheFeedInOrder(): void
    {
        $factory = new StrikeFactory(new UuidFactory($this->uuids()));
        $strikes = [
            $factory->create(-23.55, -46.63, new DateTimeImmutable('2026-12-20T14:13:51.222+00:00')),
            $factory->create(10.0, 20.0, new DateTimeImmutable('2026-12-20T14:13:52.222+00:00')),
        ];
        $queue = $this->queue();

        (new CaptureStrikesCommand($this->feed($strikes), new CaptureStrike($queue)))->handle();

        self::assertSame($strikes, $queue->pushed);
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

    private function uuids(): UuidGeneratorInterface
    {
        return new class implements UuidGeneratorInterface {
            private int $next = 0;

            public function generate(DateTimeImmutable $at): string
            {
                return sprintf('0197a3e0-0000-7000-8000-%012d', ++$this->next);
            }
        };
    }
}
