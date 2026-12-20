<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Domain;

use App\Domain\Factory\UuidFactory;
use App\Domain\Gateway\UuidGeneratorInterface;
use PHPUnit\Framework\TestCase;

final class UuidFactoryTest extends TestCase
{
    public function testWrapsTheGeneratedId(): void
    {
        $generator = new class implements UuidGeneratorInterface {
            public function generate(): string
            {
                return '0197a3e0-0000-7000-8000-000000000000';
            }
        };

        self::assertSame('0197a3e0-0000-7000-8000-000000000000', (new UuidFactory($generator))->create()->value);
    }
}
