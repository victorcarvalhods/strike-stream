<?php

declare(strict_types=1);

namespace App\Presentation\Console\Command;

use App\Application\UseCase\CaptureStrike;
use App\Domain\Gateway\StrikeFeedInterface;
use Hyperf\Command\Command;

final class CaptureStrikesCommand extends Command
{
    protected ?string $name = 'strikes:capture';

    public function __construct(
        private readonly StrikeFeedInterface $feed,
        private readonly CaptureStrike $captureStrike,
    ) {
        parent::__construct();
    }

    public function handle(): void
    {
        foreach ($this->feed->strikes() as $strike) {
            $this->captureStrike->execute($strike);
        }
    }
}
