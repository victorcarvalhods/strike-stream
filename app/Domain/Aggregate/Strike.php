<?php

declare(strict_types=1);

namespace App\Domain\Aggregate;

use App\Domain\ValueObject\Coordinates;
use App\Domain\ValueObject\Uuid;
use DateTimeImmutable;

final readonly class Strike
{
    public function __construct(
        public Uuid $id,
        public Coordinates $coordinates,
        public DateTimeImmutable $occurredAt,
        public array $detections,
    ) {
    }
}
