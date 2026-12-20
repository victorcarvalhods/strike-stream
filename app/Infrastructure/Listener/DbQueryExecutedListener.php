<?php

declare(strict_types=1);

namespace App\Infrastructure\Listener;

use Hyperf\Database\Events\QueryExecuted;
use Hyperf\Event\Contract\ListenerInterface;
use Hyperf\Logger\LoggerFactory;
use Psr\Log\LoggerInterface;

final class DbQueryExecutedListener implements ListenerInterface
{
    private readonly LoggerInterface $logger;

    public function __construct(LoggerFactory $loggerFactory)
    {
        $this->logger = $loggerFactory->get('sql');
    }

    public function listen(): array
    {
        return [
            QueryExecuted::class,
        ];
    }

    public function process(object $event): void
    {
        if ($event instanceof QueryExecuted) {
            $this->logger->debug('Query executed', [
                'sql' => $event->sql,
                'bindings' => $event->bindings,
                'time' => $event->time,
            ]);
        }
    }
}
