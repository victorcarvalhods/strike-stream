<?php

declare(strict_types=1);

namespace App\Domain\Gateway;

use App\Domain\Aggregate\Strike;
use Closure;

interface StrikeQueueInterface
{
    public function push(Strike $strike): void;

    public function consume(Closure $handler): void;
}
