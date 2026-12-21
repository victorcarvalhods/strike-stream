<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Domain;

use App\Domain\Factory\UuidFactory;
use App\Domain\Gateway\UuidGeneratorInterface;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class UuidFactoryTest extends TestCase
{
    public function testWrapsTheGeneratedId(): void
    {
        $generator = new class implements UuidGeneratorInterface {
            public function generate(DateTimeImmutable $at): string
            {
                return '0197a3e0-0000-7000-8000-000000000000';
            }
        };

        self::assertSame('0197a3e0-0000-7000-8000-000000000000', (new UuidFactory($generator))->create(new DateTimeImmutable('2024-03-15 12:30:45.123'))->value);
    }
}
