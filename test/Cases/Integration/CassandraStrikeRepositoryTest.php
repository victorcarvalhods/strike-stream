<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Integration;

use App\Domain\Factory\StrikeFactory;
use App\Domain\Repository\StrikeRepositoryInterface;
use App\Infrastructure\Persistence\CassandraConnection;
use Cassandra\Uuid;
use DateTimeImmutable;
use Hyperf\Context\ApplicationContext;
use PHPUnit\Framework\TestCase;

final class CassandraStrikeRepositoryTest extends TestCase
{
    public function testSavedStrikeIsReadBackWithItsCoordinatesMillisecondsAndDetections(): void
    {
        $container = ApplicationContext::getContainer();
        $occurredAt = new DateTimeImmutable('2026-12-20T14:13:51.222+00:00');
        $detections = [['station_id' => 12, 'latitude' => -23.5, 'longitude' => -46.6, 'time_offset_ns' => 1500]];
        $strike = $container->get(StrikeFactory::class)->create(-23.55, -46.63, $occurredAt, $detections);

        $container->get(StrikeRepositoryInterface::class)->save($strike);

        [$row] = $container->get(CassandraConnection::class)->execute(
            'SELECT latitude, longitude, occurred_at, detections FROM strikes WHERE id = ?',
            [new Uuid($strike->id->value)],
        );

        self::assertSame([-23.55, -46.63], [$row['latitude'], $row['longitude']]);
        self::assertSame($occurredAt->getTimestamp(), $row['occurred_at']->time());
        self::assertSame(222, (int) round((float) explode(' ', $row['occurred_at']->microtime())[0] * 1000));
        self::assertSame($detections, json_decode($row['detections'], true));
    }
}
