<?php

declare(strict_types=1);

namespace App\Domain\Factory;

use App\Domain\Gateway\UuidGeneratorInterface;
use App\Domain\ValueObject\Uuid;
use DateTimeImmutable;

final class UuidFactory
{
    public function __construct(private readonly UuidGeneratorInterface $generator)
    {
    }

    public function create(DateTimeImmutable $at): Uuid
    {
        return new Uuid($this->generator->generate($at));
    }
}
