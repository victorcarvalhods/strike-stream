<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Application;

use App\Application\UseCase\StoreStrike;
use App\Domain\Aggregate\Strike;
use App\Domain\Factory\StrikeFactory;
use App\Domain\Factory\UuidFactory;
use App\Domain\Gateway\UuidGeneratorInterface;
use App\Domain\Repository\StrikeRepositoryInterface;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class StoreStrikeTest extends TestCase
{
    public function testSavesTheGivenStrike(): void
    {
        $repository = $this->repository();
        $strike = (new StrikeFactory(new UuidFactory($this->uuids())))
            ->create(-23.55, -46.63, new DateTimeImmutable('2026-12-20T14:13:51.222-03:00'));

        (new StoreStrike($repository))->execute($strike);

        self::assertSame([$strike], $repository->saved);
    }

    private function uuids(): UuidGeneratorInterface
    {
        return new class implements UuidGeneratorInterface {
            public function generate(DateTimeImmutable $at): string
            {
                return '0197a3e0-0000-7000-8000-000000000000';
            }
        };
    }

    private function repository(): object
    {
        return new class implements StrikeRepositoryInterface {
            public array $saved = [];

            public function save(Strike $strike): void
            {
                $this->saved[] = $strike;
            }
        };
    }
}
