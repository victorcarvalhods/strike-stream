<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Infrastructure;

use App\Infrastructure\Logger\StdoutLogger;
use Monolog\Level;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class StdoutLoggerTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('APP_ENV=testing');
    }

    #[TestWith(['prod', false])]
    #[TestWith(['dev', true])]
    public function testDebugIsDisabledOnlyInProduction(string $environment, bool $debugEnabled): void
    {
        putenv("APP_ENV={$environment}");

        self::assertSame($debugEnabled, (new StdoutLogger())->isHandling(Level::Debug));
    }
}
