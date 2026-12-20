<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Aggregate\Strike;
use App\Domain\Repository\StrikeRepositoryInterface;
use App\Domain\ValueObject\Detection;
use Cassandra\Timestamp;
use Cassandra\Uuid;

final class CassandraStrikeRepository implements StrikeRepositoryInterface
{
    public function __construct(private readonly CassandraConnection $connection)
    {
    }

    public function save(Strike $strike): void
    {
        $detections = array_map(
            static fn (Detection $detection): array => [
                'station_id' => $detection->stationId,
                'latitude' => $detection->coordinates->latitude,
                'longitude' => $detection->coordinates->longitude,
                'time_offset_ns' => $detection->timeOffsetInNanoseconds,
            ],
            $strike->detections,
        );

        $this->connection->execute(
            'INSERT INTO strikes (id, latitude, longitude, occurred_at, detections) VALUES (?, ?, ?, ?, ?)',
            [
                new Uuid($strike->id->value),
                $strike->coordinates->latitude,
                $strike->coordinates->longitude,
                new Timestamp((int) $strike->occurredAt->format('U'), (int) $strike->occurredAt->format('u')),
                json_encode($detections),
            ],
        );
    }
}
