<?php

declare(strict_types=1);

namespace App\Presentation\Process;

use App\Application\UseCase\StoreStrike;
use App\Domain\Gateway\StrikeConsumerInterface;
use Psr\Container\ContainerInterface;

final class StoreStrikesProcess extends AbstractProcess
{
    public string $name = 'store-strikes';

    public function __construct(
        ContainerInterface $container,
        private readonly StrikeConsumerInterface $consumer,
        private readonly StoreStrike $storeStrike,
    ) {
        parent::__construct($container);
    }

    public function handle(): void
    {
        $this->consumer->consume($this->storeStrike->execute(...));
    }
}
