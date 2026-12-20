<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Infrastructure;

use App\Infrastructure\Uuid\RamseyUuidGenerator;
use PHPUnit\Framework\TestCase;

final class RamseyUuidGeneratorTest extends TestCase
{
    public function testGeneratesVersion7Uuid(): void
    {
        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            (new RamseyUuidGenerator())->generate(),
        );
    }

    public function testTimestampIsCurrentUnixMilliseconds(): void
    {
        $before = (int) floor(microtime(true) * 1000);
        $value = (new RamseyUuidGenerator())->generate();
        $after = (int) floor(microtime(true) * 1000);

        $milliseconds = hexdec(str_replace('-', '', substr($value, 0, 13)));

        self::assertGreaterThanOrEqual($before, $milliseconds);
        self::assertLessThanOrEqual($after, $milliseconds);
    }
}
