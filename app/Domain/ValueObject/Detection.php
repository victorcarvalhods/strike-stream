<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

final readonly class Detection
{
    public function __construct(
        public int $stationId,
        public Coordinates $coordinates,
        public int $timeOffsetInNanoseconds,
    ) {
    }
}
