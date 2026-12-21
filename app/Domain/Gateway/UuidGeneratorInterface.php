<?php

declare(strict_types=1);

namespace App\Domain\Gateway;

use DateTimeImmutable;

interface UuidGeneratorInterface
{
    public function generate(DateTimeImmutable $at): string;
}
