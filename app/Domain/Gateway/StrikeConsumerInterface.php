<?php

declare(strict_types=1);

namespace App\Domain\Gateway;

interface StrikeConsumerInterface
{
    public function consume(callable $handler): void;
}
