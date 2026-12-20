<?php

declare(strict_types=1);

namespace App\Domain\Aggregate;

use App\Domain\Exception\InvalidCoordinates;
use App\Domain\ValueObject\Uuid;
use DateTimeImmutable;

final readonly class Strike
{
    public function __construct(
        public Uuid $id,
        public float $latitude,
        public float $longitude,
        public DateTimeImmutable $occurredAt,
    ) {
        if (abs($latitude) > 90 || abs($longitude) > 180) {
            throw new InvalidCoordinates();
        }
    }
}
