<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Infrastructure;

use App\Infrastructure\Persistence\Geohash;
use PHPUnit\Framework\TestCase;

final class GeohashTest extends TestCase
{
    public function testEncodesKnownPoints(): void
    {
        self::assertSame('ezs42', Geohash::encode(42.6, -5.6, 5));
        self::assertSame('6gyf4', Geohash::encode(-23.55, -46.63, 5));
    }

    public function testPrefixesCoverPrecisionsTwoToFive(): void
    {
        self::assertSame(['6g', '6gy', '6gyf', '6gyf4'], Geohash::prefixes(-23.55, -46.63));
    }

    public function testCoversRectangleWithCellsOfTheGivenPrecision(): void
    {
        self::assertSame(['6g'], Geohash::cover(-24.0, -47.0, -23.0, -46.0, 2));
        self::assertSame(['6gy'], Geohash::cover(-23.6, -46.7, -23.5, -46.6, 3));
    }

    public function testCoversRectangleCrossingTheAntimeridian(): void
    {
        self::assertSame(['rz', '2p', 'xb', '80'], Geohash::cover(-1.0, 179.0, 1.0, -179.0, 2));
    }
}
