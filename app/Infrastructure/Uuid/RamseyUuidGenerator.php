<?php

declare(strict_types=1);

namespace App\Infrastructure\Uuid;

use App\Domain\Gateway\UuidGeneratorInterface;
use DateTimeImmutable;
use Ramsey\Uuid\Uuid;

final class RamseyUuidGenerator implements UuidGeneratorInterface
{
    public function generate(DateTimeImmutable $at): string
    {
        return Uuid::uuid7($at)->toString();
    }
}
