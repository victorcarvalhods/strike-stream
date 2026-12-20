<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Domain\Aggregate\Strike;
use App\Domain\Repository\StrikeRepositoryInterface;

final class StoreStrike
{
    public function __construct(private readonly StrikeRepositoryInterface $strikes)
    {
    }

    public function execute(Strike $strike): void
    {
        $this->strikes->save($strike);
    }
}
