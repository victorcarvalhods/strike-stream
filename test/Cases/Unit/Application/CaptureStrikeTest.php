<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Application;

use App\Application\UseCase\CaptureStrike;
use App\Domain\Aggregate\Strike;
use App\Domain\Factory\StrikeFactory;
use App\Domain\Factory\UuidFactory;
use App\Domain\Gateway\StrikeQueueInterface;
use App\Domain\Gateway\UuidGeneratorInterface;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class CaptureStrikeTest extends TestCase
{
    public function testPushesTheGivenStrikeToTheQueue(): void
    {
        $strike = (new StrikeFactory(new UuidFactory($this->uuids())))
            ->create(-23.55, -46.63, new DateTimeImmutable('2026-12-20T14:13:51.222+00:00'));
        $queue = $this->queue();

        (new CaptureStrike($queue))->execute($strike);

        self::assertSame([$strike], $queue->pushed);
    }

    private function uuids(): UuidGeneratorInterface
    {
        return new class implements UuidGeneratorInterface {
            public function generate(DateTimeImmutable $at): string
            {
                return '0197a3e0-0000-7000-8000-000000000001';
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
