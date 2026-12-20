<?php

declare(strict_types=1);

namespace App\Domain\Factory;

use App\Domain\ValueObject\Uuid;
use Ramsey\Uuid\Uuid as RamseyUuid;

final class UuidFactory
{
    public function create(): Uuid
    {
        return new Uuid(RamseyUuid::uuid7()->toString());
    }
}
