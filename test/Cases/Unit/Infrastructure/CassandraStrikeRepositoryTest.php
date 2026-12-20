<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Infrastructure;

use App\Domain\Aggregate\Strike;
use App\Domain\ValueObject\Coordinates;
use App\Domain\ValueObject\Detection;
use App\Domain\ValueObject\Uuid;
use App\Infrastructure\Persistence\CassandraConnection;
use App\Infrastructure\Persistence\CassandraStrikeRepository;
use DateTimeImmutable;
use Mockery;
use PHPUnit\Framework\TestCase;

final class CassandraStrikeRepositoryTest extends TestCase
{
    public function testSavesStrikeWithCassandraTypes(): void
    {
        $sent = [];
        $connection = Mockery::mock(CassandraConnection::class);
        $connection->expects('execute')->andReturnUsing(function (string $cql, array $arguments) use (&$sent): array {
            $sent = [$cql, $arguments];

            return [];
        });

        (new CassandraStrikeRepository($connection))->save(new Strike(
            new Uuid('0197a3e0-0000-7000-8000-000000000000'),
            new Coordinates(-23.55, -46.63),
            new DateTimeImmutable('2026-12-20T14:13:51.222-03:00'),
            [new Detection(12, new Coordinates(-23.5, -46.6), 1500)],
        ));

        [$cql, $arguments] = $sent;
        self::assertSame(
            'INSERT INTO strikes (id, latitude, longitude, occurred_at, detections) VALUES (?, ?, ?, ?, ?)',
            $cql,
        );
        self::assertSame('0197a3e0-0000-7000-8000-000000000000', (string) $arguments[0]);
        self::assertSame([-23.55, -46.63], [$arguments[1], $arguments[2]]);
        self::assertSame(1797786831, $arguments[3]->time());
        self::assertSame('0.22200000 1797786831', $arguments[3]->microtime());
        self::assertSame(
            '[{"station_id":12,"latitude":-23.5,"longitude":-46.6,"time_offset_ns":1500}]',
            $arguments[4],
        );
    }
}
