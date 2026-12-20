<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Domain\Aggregate\Strike;
use App\Domain\Factory\StrikeFactory;
use App\Domain\Repository\StrikeRepositoryInterface;
use DateTimeImmutable;

final class StoreStrike
{
    public function __construct(
        private readonly StrikeRepositoryInterface $strikes,
        private readonly StrikeFactory $factory,
    ) {
    }

    public function execute(float $latitude, float $longitude, DateTimeImmutable $occurredAt): Strike
    {
        $strike = $this->factory->create($latitude, $longitude, $occurredAt);
        $this->strikes->save($strike);

        return $strike;
    }
}
