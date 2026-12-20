<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Aggregate\Strike;
use App\Domain\Repository\StrikeRepositoryInterface;
use App\Domain\ValueObject\Detection;
use Cassandra\Set;
use Cassandra\Timestamp;
use Cassandra\Type;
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

        $geohashes = new Set(Type::text());
        foreach (Geohash::prefixes($strike->coordinates->latitude, $strike->coordinates->longitude) as $geohash) {
            $geohashes->add($geohash);
        }

        $stations = new Set(Type::int());
        foreach ($strike->detections as $detection) {
            $stations->add($detection->stationId);
        }

        $this->connection->execute(
            'INSERT INTO strikes (id, latitude, longitude, occurred_at, detections, geohashes, stations) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                new Uuid($strike->id->value),
                $strike->coordinates->latitude,
                $strike->coordinates->longitude,
                new Timestamp((int) $strike->occurredAt->format('U'), (int) $strike->occurredAt->format('u')),
                json_encode($detections),
                $geohashes,
                $stations,
            ],
        );
    }
}
