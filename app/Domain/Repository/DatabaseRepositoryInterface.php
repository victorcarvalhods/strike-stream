<?php

declare(strict_types=1);

namespace App\Domain\Repository;

interface DatabaseRepositoryInterface
{
    public function isAvailable(): bool;
}
