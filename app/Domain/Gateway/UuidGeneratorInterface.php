<?php

declare(strict_types=1);

namespace App\Domain\Gateway;

interface UuidGeneratorInterface
{
    public function generate(): string;
}
