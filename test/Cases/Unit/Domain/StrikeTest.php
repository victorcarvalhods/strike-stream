<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Domain;

use App\Domain\Aggregate\Strike;
use App\Domain\Exception\InvalidCoordinates;
use App\Domain\ValueObject\Uuid;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class StrikeTest extends TestCase
{
    public function testCoordinatesOnTheLimitsAreAccepted(): void
    {
        $strike = new Strike(new Uuid('0197a3e0-0000-7000-8000-000000000000'), -90.0, 180.0, new DateTimeImmutable());

        self::assertSame(-90.0, $strike->latitude);
        self::assertSame(180.0, $strike->longitude);
    }

    #[TestWith([90.5, 0.0])]
    #[TestWith([-91.0, 0.0])]
    #[TestWith([0.0, 180.5])]
    #[TestWith([0.0, -181.0])]
    public function testCoordinatesOutOfRangeAreRejected(float $latitude, float $longitude): void
    {
        $this->expectException(InvalidCoordinates::class);

        new Strike(new Uuid('0197a3e0-0000-7000-8000-000000000000'), $latitude, $longitude, new DateTimeImmutable());
    }
}
