<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Integration;

use App\Domain\Repository\DatabaseRepositoryInterface;
use App\Infrastructure\Persistence\DbDatabaseRepository;
use Hyperf\Testing\TestCase;
use RuntimeException;

final class ErrorResponseTest extends TestCase
{
    protected function tearDown(): void
    {
        $this->container->set(DatabaseRepositoryInterface::class, DbDatabaseRepository::class);
        parent::tearDown();
    }

    public function testUnknownRouteReturnsNotFoundEnvelope(): void
    {
        $this->get('/nao-existe')
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'not_found')
            ->assertJsonPath('data', null);
    }

    public function testUnexpectedErrorDoesNotExposeDetails(): void
    {
        $this->container->set(DatabaseRepositoryInterface::class, new class implements DatabaseRepositoryInterface {
            public function isAvailable(): bool
            {
                throw new RuntimeException('segredo-do-banco');
            }
        });

        $response = $this->get('/health')
            ->assertStatus(500)
            ->assertJsonPath('error.code', 'internal_error');

        self::assertStringNotContainsString('segredo-do-banco', (string) $response->getBody());
    }
}
