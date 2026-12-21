<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Infrastructure;

use App\Infrastructure\Uuid\RamseyUuidGenerator;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class RamseyUuidGeneratorTest extends TestCase
{
    public function testGeneratesVersion7Uuid(): void
    {
        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            (new RamseyUuidGenerator())->generate(new DateTimeImmutable()),
        );
    }

    public function testTimestampIsTheGivenDateInUnixMilliseconds(): void
    {
        $at = new DateTimeImmutable('2024-03-15 12:30:45.123456', new DateTimeZone('UTC'));

        $value = (new RamseyUuidGenerator())->generate($at);

        self::assertSame((int) $at->format('Uv'), hexdec(str_replace('-', '', substr($value, 0, 13))));
    }
}
