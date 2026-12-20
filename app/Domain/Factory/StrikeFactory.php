<?php

declare(strict_types=1);

namespace App\Domain\Factory;

use App\Domain\Aggregate\Strike;
use DateTimeImmutable;

final class StrikeFactory
{
    public function __construct(private readonly UuidFactory $uuids)
    {
    }

    public function create(float $latitude, float $longitude, DateTimeImmutable $occurredAt): Strike
    {
        return new Strike($this->uuids->create(), $latitude, $longitude, $occurredAt);
    }
}
