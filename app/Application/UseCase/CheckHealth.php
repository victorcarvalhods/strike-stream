<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Domain\Repository\DatabaseRepositoryInterface;

final class CheckHealth
{
    public function __construct(private readonly DatabaseRepositoryInterface $repository)
    {
    }

    public function execute(): array
    {
        return ['database' => $this->repository->isAvailable()];
    }
}
