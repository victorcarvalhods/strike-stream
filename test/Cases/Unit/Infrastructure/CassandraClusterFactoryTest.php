<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Infrastructure;

use App\Infrastructure\Persistence\CassandraClusterFactory;
use Cassandra\Cluster;
use Hyperf\Config\Config;
use Hyperf\Contract\ConfigInterface;
use Mockery;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

final class CassandraClusterFactoryTest extends TestCase
{
    public function testBuildsClusterWithCredentialsWithoutConnecting(): void
    {
        $config = new Config(['cassandra' => [
            'hosts' => ['cassandra'],
            'port' => 9042,
            'keyspace' => 'strike_stream',
            'username' => 'strike',
            'password' => 'secret',
            'connect_timeout' => 2.0,
            'request_timeout' => 2.0,
        ]]);
        $container = Mockery::mock(ContainerInterface::class);
        $container->allows('get')->with(ConfigInterface::class)->andReturn($config);

        self::assertInstanceOf(Cluster::class, (new CassandraClusterFactory())($container));
    }
}
