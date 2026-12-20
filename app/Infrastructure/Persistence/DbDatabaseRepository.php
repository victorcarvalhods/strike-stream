<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Repository\DatabaseRepositoryInterface;
use Hyperf\DbConnection\Db;
use Throwable;

final class DbDatabaseRepository implements DatabaseRepositoryInterface
{
    public function __construct(private readonly Db $db)
    {
    }

    public function isAvailable(): bool
    {
        try {
            $this->db->select('SELECT 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
