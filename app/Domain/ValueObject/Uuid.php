<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

final readonly class Uuid
{
    public function __construct(public string $value)
    {
    }
}
