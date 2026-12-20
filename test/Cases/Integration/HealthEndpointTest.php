<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Integration;

use Hyperf\Testing\TestCase;

final class HealthEndpointTest extends TestCase
{
    public function testDatabaseIsReachable(): void
    {
        $this->get('/health')->assertOk()->assertJson(['database' => true]);
    }
}
