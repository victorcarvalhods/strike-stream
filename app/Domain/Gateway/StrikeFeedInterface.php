<?php

declare(strict_types=1);

namespace App\Domain\Gateway;

interface StrikeFeedInterface
{
    public function strikes(): iterable;
}
