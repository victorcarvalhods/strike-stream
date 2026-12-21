<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Domain;

use App\Domain\Factory\StrikeFactory;
use App\Domain\Factory\UuidFactory;
use App\Domain\Gateway\UuidGeneratorInterface;
use App\Domain\ValueObject\Coordinates;
use App\Domain\ValueObject\Detection;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class StrikeFactoryTest extends TestCase
{
    public function testCreateGeneratesTheIdAndBuildsTheDetections(): void
    {
        $strike = $this->factory()->create(-23.55, -46.63, new DateTimeImmutable(), [$this->detection()]);

        self::assertSame('0197a3e0-0000-7000-8000-000000000000', $strike->id->value);
        self::assertEquals([new Detection(12, new Coordinates(-23.5, -46.6), 1500)], $strike->detections);
    }

    public function testCreateGeneratesTheIdFromOccurredAt(): void
    {
        $occurredAt = new DateTimeImmutable('2024-03-15 12:30:45.123');
        $generator = new class implements UuidGeneratorInterface {
            public ?DateTimeImmutable $received = null;

            public function generate(DateTimeImmutable $at): string
            {
                $this->received = $at;

                return '0197a3e0-0000-7000-8000-000000000000';
            }
        };

        (new StrikeFactory(new UuidFactory($generator)))->create(-23.55, -46.63, $occurredAt);

        self::assertSame($occurredAt, $generator->received);
    }

    public function testReconstituteKeepsTheStoredIdAndBuildsTheDetections(): void
    {
        $strike = $this->factory()->reconstitute(
            '0197a3e1-0000-7000-8000-000000000000',
            -23.55,
            -46.63,
            new DateTimeImmutable(),
            [$this->detection()],
        );

        self::assertSame('0197a3e1-0000-7000-8000-000000000000', $strike->id->value);
        self::assertEquals([new Detection(12, new Coordinates(-23.5, -46.6), 1500)], $strike->detections);
    }

    private function detection(): array
    {
        return ['station_id' => 12, 'latitude' => -23.5, 'longitude' => -46.6, 'time_offset_ns' => 1500];
    }

    private function factory(): StrikeFactory
    {
        $generator = new class implements UuidGeneratorInterface {
            public function generate(DateTimeImmutable $at): string
            {
                return '0197a3e0-0000-7000-8000-000000000000';
            }
        };

        return new StrikeFactory(new UuidFactory($generator));
    }
}
