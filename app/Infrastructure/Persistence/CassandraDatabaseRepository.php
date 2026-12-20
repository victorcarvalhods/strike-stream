<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Repository\DatabaseRepositoryInterface;
use Throwable;

final class CassandraDatabaseRepository implements DatabaseRepositoryInterface
{
    public function __construct(private readonly CassandraConnection $connection)
    {
    }

    public function isAvailable(): bool
    {
        try {
            $this->connection->execute('SELECT release_version FROM system.local');

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
