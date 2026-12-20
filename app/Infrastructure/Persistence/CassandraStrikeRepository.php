<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Aggregate\Strike;
use App\Domain\Repository\StrikeRepositoryInterface;
use Cassandra\Timestamp;
use Cassandra\Uuid;

final class CassandraStrikeRepository implements StrikeRepositoryInterface
{
    public function __construct(private readonly CassandraConnection $connection)
    {
    }

    public function save(Strike $strike): void
    {
        $this->connection->execute(
            'INSERT INTO strikes (id, latitude, longitude, occurred_at) VALUES (?, ?, ?, ?)',
            [
                new Uuid($strike->id->value),
                $strike->latitude,
                $strike->longitude,
                new Timestamp((int) $strike->occurredAt->format('U'), (int) $strike->occurredAt->format('u')),
            ],
        );
    }
}
