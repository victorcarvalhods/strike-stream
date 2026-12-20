<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Integration;

use App\Domain\Factory\StrikeFactory;
use App\Domain\Repository\StrikeRepositoryInterface;
use App\Infrastructure\Persistence\CassandraConnection;
use App\Infrastructure\Persistence\Geohash;
use Cassandra\Timestamp;
use Cassandra\Uuid;
use DateTimeImmutable;
use Hyperf\Context\ApplicationContext;
use PHPUnit\Framework\TestCase;

final class StrikeQueryIndexesTest extends TestCase
{
    private const BY_DATE = 'SELECT id FROM strikes WHERE occurred_at >= ? AND occurred_at < ?';

    private const BY_DATE_AND_CELL = self::BY_DATE . ' AND geohashes CONTAINS ?';

    private const BY_DATE_AND_STATION = self::BY_DATE . ' AND stations CONTAINS ?';

    private const BY_DATE_CELL_AND_STATION = self::BY_DATE . ' AND geohashes CONTAINS ? AND stations CONTAINS ?';

    private array $ids = [];

    protected function tearDown(): void
    {
        $connection = ApplicationContext::getContainer()->get(CassandraConnection::class);
        foreach ($this->ids as $id) {
            $connection->execute('DELETE FROM strikes WHERE id = ?', [new Uuid($id)]);
        }
    }

    public function testFiltersByDateCellAndStationWithoutAllowFiltering(): void
    {
        $container = ApplicationContext::getContainer();
        $factory = $container->get(StrikeFactory::class);
        $repository = $container->get(StrikeRepositoryInterface::class);
        $connection = $container->get(CassandraConnection::class);

        $start = (new DateTimeImmutable('2090-01-01T00:00:00+00:00'))->modify('+' . random_int(0, 10 ** 9) . ' seconds');
        $at = static fn (int $minutes): DateTimeImmutable => $start->modify("+{$minutes} minutes");
        $saoPaulo = [-23.55, -46.63];
        $cell = Geohash::prefixes(...$saoPaulo)[1];

        $strikes = [
            'inCellStation12' => $factory->create(-23.55, -46.63, $at(10), [['station_id' => 12, 'latitude' => -23.5, 'longitude' => -46.6, 'time_offset_ns' => 0]]),
            'inCellStation7' => $factory->create(-23.56, -46.64, $at(20), [['station_id' => 7, 'latitude' => -23.5, 'longitude' => -46.6, 'time_offset_ns' => 0]]),
            'elsewhereStation12' => $factory->create(-22.9, -43.2, $at(30), [['station_id' => 12, 'latitude' => -22.9, 'longitude' => -43.2, 'time_offset_ns' => 0]]),
            'outsideDate' => $factory->create(-23.55, -46.63, $at(120), [['station_id' => 12, 'latitude' => -23.5, 'longitude' => -46.6, 'time_offset_ns' => 0]]),
        ];
        foreach ($strikes as $strike) {
            $repository->save($strike);
            $this->ids[] = $strike->id->value;
        }
        $id = fn (string $name): string => $strikes[$name]->id->value;

        $from = new Timestamp($start->getTimestamp(), 0);
        $to = new Timestamp($at(60)->getTimestamp(), 0);
        $run = fn (string $cql, array $extra): array => array_map(
            static fn (array $row): string => (string) $row['id'],
            $connection->execute($cql . ' LIMIT 100', [$from, $to, ...$extra]),
        );

        self::assertEqualsCanonicalizing(
            [$id('inCellStation12'), $id('inCellStation7'), $id('elsewhereStation12')],
            $run(self::BY_DATE, []),
        );
        self::assertEqualsCanonicalizing(
            [$id('inCellStation12'), $id('inCellStation7')],
            $run(self::BY_DATE_AND_CELL, [$cell]),
        );
        self::assertEqualsCanonicalizing(
            [$id('inCellStation12'), $id('elsewhereStation12')],
            $run(self::BY_DATE_AND_STATION, [12]),
        );
        self::assertSame(
            [$id('inCellStation12')],
            $run(self::BY_DATE_CELL_AND_STATION, [$cell, 12]),
        );
    }
}
