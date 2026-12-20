<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Domain\Aggregate\Strike;
use App\Domain\Gateway\StrikeQueueInterface;

final class CaptureStrike
{
    public function __construct(private readonly StrikeQueueInterface $queue)
    {
    }

    public function execute(Strike $strike): void
    {
        $this->queue->push($strike);
    }
}
