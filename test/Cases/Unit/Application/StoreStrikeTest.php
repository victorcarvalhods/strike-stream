<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Application;

use App\Application\UseCase\StoreStrike;
use App\Domain\Aggregate\Strike;
use App\Domain\Exception\InvalidCoordinates;
use App\Domain\Factory\StrikeFactory;
use App\Domain\Factory\UuidFactory;
use App\Domain\Gateway\UuidGeneratorInterface;
use App\Domain\Repository\StrikeRepositoryInterface;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class StoreStrikeTest extends TestCase
{
    public function testSavesTheCreatedStrike(): void
    {
        $repository = $this->repository();
        $occurredAt = new DateTimeImmutable('2026-12-20T14:13:51.222-03:00');

        $strike = $this->useCase($repository)->execute(-23.55, -46.63, $occurredAt);

        self::assertSame([$strike], $repository->saved);
    }

    public function testInvalidCoordinatesAreNotSaved(): void
    {
        $repository = $this->repository();

        $this->expectException(InvalidCoordinates::class);

        try {
            $this->useCase($repository)->execute(91.0, 0.0, new DateTimeImmutable());
        } finally {
            self::assertSame([], $repository->saved);
        }
    }

    private function useCase(StrikeRepositoryInterface $repository): StoreStrike
    {
        return new StoreStrike($repository, new StrikeFactory(new UuidFactory($this->uuids())));
    }

    private function uuids(): UuidGeneratorInterface
    {
        return new class implements UuidGeneratorInterface {
            public function generate(): string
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
