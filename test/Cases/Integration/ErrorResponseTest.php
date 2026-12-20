<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Integration;

use Hyperf\Testing\TestCase;

final class ErrorResponseTest extends TestCase
{
    public function testUnknownRouteReturnsNotFoundEnvelope(): void
    {
        $this->get('/unknown')
            ->assertStatus(404)
            ->assertExactJson([
                'data' => null,
                'error' => ['code' => 'not_found', 'message' => 'Rota não encontrada.', 'details' => []],
                'meta' => [],
            ]);
    }
}
