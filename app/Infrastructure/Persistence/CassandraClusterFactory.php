<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use Cassandra;
use Cassandra\Cluster;
use Hyperf\Contract\ConfigInterface;
use Psr\Container\ContainerInterface;

final class CassandraClusterFactory
{
    public function __invoke(ContainerInterface $container): Cluster
    {
        $config = $container->get(ConfigInterface::class)->get('cassandra');

        $builder = Cassandra::cluster()
            ->withContactPoints(...$config['hosts'])
            ->withPort($config['port'])
            ->withPersistentSessions(true)
            ->withConnectTimeout($config['connect_timeout'])
            ->withRequestTimeout($config['request_timeout']);

        if ($config['username'] !== '') {
            $builder = $builder->withCredentials($config['username'], $config['password']);
        }

        return $builder->build();
    }
}
