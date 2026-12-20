<?php

declare(strict_types=1);

namespace App\Presentation\Process;

use Hyperf\Process\AbstractProcess as HyperfAbstractProcess;

abstract class AbstractProcess extends HyperfAbstractProcess
{
    public int $nums = 1;
}
