<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Domain;

use App\Domain\Factory\UuidFactory;
use PHPUnit\Framework\TestCase;

final class UuidFactoryTest extends TestCase
{
    public function testCreatesVersion7Uuid(): void
    {
        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            (new UuidFactory())->create()->value,
        );
    }

    public function testTimestampIsCurrentUnixMilliseconds(): void
    {
        $before = (int) floor(microtime(true) * 1000);
        $value = (new UuidFactory())->create()->value;
        $after = (int) floor(microtime(true) * 1000);

        $milliseconds = hexdec(str_replace('-', '', substr($value, 0, 13)));

        self::assertGreaterThanOrEqual($before, $milliseconds);
        self::assertLessThanOrEqual($after, $milliseconds);
    }
}
