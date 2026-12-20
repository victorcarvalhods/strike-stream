<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use Cassandra\Cluster;
use Hyperf\Contract\ConfigInterface;
use Hyperf\Logger\LoggerFactory;
use Psr\Log\LoggerInterface;

class CassandraConnection
{
    private readonly LoggerInterface $logger;

    public function __construct(
        private readonly Cluster $cluster,
        private readonly ConfigInterface $config,
        LoggerFactory $loggerFactory,
    ) {
        $this->logger = $loggerFactory->get('sql');
    }

    public function execute(string $cql, array $arguments = []): array
    {
        $start = microtime(true);
        $session = $this->cluster->connect($this->config->get('cassandra.keyspace'));
        $rows = iterator_to_array($session->executeAsync($cql, ['arguments' => $arguments])->get());

        $this->logger->debug('Query executed', ['cql' => $cql, 'time' => microtime(true) - $start]);

        return $rows;
    }
}
