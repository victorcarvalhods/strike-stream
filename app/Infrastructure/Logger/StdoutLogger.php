<?php

declare(strict_types=1);

namespace App\Infrastructure\Logger;

use Hyperf\Contract\StdoutLoggerInterface;
use Monolog\Formatter\JsonFormatter;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;

final class StdoutLogger extends Logger implements StdoutLoggerInterface
{
    public function __construct()
    {
        $production = getenv('APP_ENV') === 'prod';
        $handler = new StreamHandler('php://stdout', $production ? Level::Info : Level::Debug);
        $handler->setFormatter($production ? new JsonFormatter() : new LineFormatter(null, 'Y-m-d H:i:s', true));

        parent::__construct('hyperf', [$handler]);
    }
}
