<?php

declare(strict_types=1);

namespace App\Presentation\Process;

use App\Application\UseCase\CaptureStrikes;
use App\Domain\Gateway\StrikeFeedInterface;
use Psr\Container\ContainerInterface;

final class CaptureStrikesProcess extends AbstractProcess
{
    public string $name = 'capture-strikes';

    public function __construct(
        ContainerInterface $container,
        private readonly StrikeFeedInterface $feed,
        private readonly CaptureStrikes $captureStrikes,
    ) {
        parent::__construct($container);
    }

    public function handle(): void
    {
        foreach ($this->feed->strikes() as $strike) {
            $this->captureStrikes->execute($strike);
        }
    }
}
