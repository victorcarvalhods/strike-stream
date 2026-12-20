<?php

declare(strict_types=1);

namespace App\Domain\Gateway;

use App\Domain\Aggregate\Strike;

interface StrikeQueueInterface
{
    public function push(Strike $strike): void;
}
