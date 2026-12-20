<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Integration;

use App\Infrastructure\Persistence\CassandraConnection;
use Cassandra\Uuid;
use Hyperf\Context\ApplicationContext;
use Hyperf\Testing\TestCase;

final class StrikeEndpointTest extends TestCase
{
    public function testStoredStrikeKeepsItsValuesAndMilliseconds(): void
    {
        $response = $this->json('/v1/strikes', [
            'latitude' => -23.55,
            'longitude' => -46.63,
            'occurred_at' => '2026-12-20T14:13:51.222-03:00',
        ])->assertStatus(201);
        $id = $response->json('data.id');

        $rows = ApplicationContext::getContainer()
            ->get(CassandraConnection::class)
            ->execute('SELECT latitude, longitude, occurred_at FROM strikes WHERE id = ?', [new Uuid($id)]);

        self::assertCount(1, $rows);
        self::assertSame(-23.55, $rows[0]['latitude']);
        self::assertSame(-46.63, $rows[0]['longitude']);
        self::assertSame(1797786831, $rows[0]['occurred_at']->time());
        self::assertSame('0.22200000 1797786831', $rows[0]['occurred_at']->microtime());
    }

    public function testOutOfRangeCoordinatesAreUnprocessable(): void
    {
        $this->json('/v1/strikes', [
            'latitude' => 91,
            'longitude' => 0,
            'occurred_at' => '2026-12-20T14:13:51.222-03:00',
        ])->assertStatus(422)->assertJsonPath('error.code', 'invalid_coordinates');
    }
}
