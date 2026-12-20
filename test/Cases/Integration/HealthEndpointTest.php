<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Integration;

use App\Domain\Repository\DatabaseRepositoryInterface;
use App\Infrastructure\Persistence\DbDatabaseRepository;
use Hyperf\Testing\TestCase;

final class HealthEndpointTest extends TestCase
{
    protected function tearDown(): void
    {
        $this->container->set(DatabaseRepositoryInterface::class, DbDatabaseRepository::class);
        parent::tearDown();
    }

    public function testDatabaseIsReachable(): void
    {
        $this->get('/health')->assertOk()->assertJson(['database' => true]);
    }

    public function testReturnsServiceUnavailableWhenDatabaseIsDown(): void
    {
        $this->container->set(DatabaseRepositoryInterface::class, new class implements DatabaseRepositoryInterface {
            public function isAvailable(): bool
            {
                return false;
            }
        });

        $this->get('/health')->assertStatus(503)->assertJson(['database' => false]);
    }
}
