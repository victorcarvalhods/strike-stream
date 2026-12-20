<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Aggregate\Strike;

interface StrikeRepositoryInterface
{
    public function save(Strike $strike): void;
}
