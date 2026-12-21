<?php

declare(strict_types=1);

namespace App\Domain\Factory;

use App\Domain\Aggregate\Strike;
use App\Domain\ValueObject\Coordinates;
use App\Domain\ValueObject\Detection;
use App\Domain\ValueObject\Uuid;
use DateTimeImmutable;

final class StrikeFactory
{
    public function __construct(private readonly UuidFactory $uuids)
    {
    }

    public function create(
        float $latitude,
        float $longitude,
        DateTimeImmutable $occurredAt,
        array $detections = [],
    ): Strike {
        return $this->build($this->uuids->create($occurredAt), $latitude, $longitude, $occurredAt, $detections);
    }

    public function reconstitute(
        string $id,
        float $latitude,
        float $longitude,
        DateTimeImmutable $occurredAt,
        array $detections,
    ): Strike {
        return $this->build(new Uuid($id), $latitude, $longitude, $occurredAt, $detections);
    }

    private function build(
        Uuid $id,
        float $latitude,
        float $longitude,
        DateTimeImmutable $occurredAt,
        array $detections,
    ): Strike {
        return new Strike(
            $id,
            new Coordinates($latitude, $longitude),
            $occurredAt,
            array_map(
                static fn (array $detection): Detection => new Detection(
                    $detection['station_id'],
                    new Coordinates($detection['latitude'], $detection['longitude']),
                    $detection['time_offset_ns'],
                ),
                $detections,
            ),
        );
    }
}
