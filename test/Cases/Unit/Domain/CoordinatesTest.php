<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Domain;

use App\Domain\Exception\InvalidCoordinates;
use App\Domain\ValueObject\Coordinates;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class CoordinatesTest extends TestCase
{
    public function testCoordinatesOnTheLimitsAreAccepted(): void
    {
        $coordinates = new Coordinates(-90.0, 180.0);

        self::assertSame(-90.0, $coordinates->latitude);
        self::assertSame(180.0, $coordinates->longitude);
    }

    #[TestWith([90.5, 0.0])]
    #[TestWith([-91.0, 0.0])]
    #[TestWith([0.0, 180.5])]
    #[TestWith([0.0, -181.0])]
    public function testCoordinatesOutOfRangeAreRejected(float $latitude, float $longitude): void
    {
        $this->expectException(InvalidCoordinates::class);

        new Coordinates($latitude, $longitude);
    }
}
