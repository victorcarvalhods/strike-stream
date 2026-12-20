<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Domain\Aggregate\Strike;
use App\Domain\Factory\StrikeFactory;
use App\Domain\Gateway\StrikeConsumerInterface;
use App\Domain\Gateway\StrikeQueueInterface;
use App\Domain\ValueObject\Detection;
use DateTimeImmutable;
use Hyperf\Process\ProcessManager;
use Hyperf\Redis\Redis;

final class RedisStrikeQueue implements StrikeQueueInterface, StrikeConsumerInterface
{
    private const STREAM = 'lightning-events';

    private const GROUP = 'strike-storage';

    private const CONSUMER = 'storage';

    private const MAX_LENGTH = 100000;

    private const BATCH_SIZE = 100;

    private const BLOCK_MILLISECONDS = 5000;

    public function __construct(
        private readonly Redis $redis,
        private readonly StrikeFactory $strikes,
    ) {
    }

    public function push(Strike $strike): void
    {
        $this->redis->xAdd(
            self::STREAM,
            '*',
            ['strike' => json_encode($this->serialize($strike))],
            self::MAX_LENGTH,
            true,
        );
    }

    public function consume(callable $handler): void
    {
        $this->redis->xGroup('CREATE', self::STREAM, self::GROUP, '0', true);
        $position = '0';

        while (ProcessManager::isRunning()) {
            $response = $this->redis->xReadGroup(
                self::GROUP,
                self::CONSUMER,
                [self::STREAM => $position],
                self::BATCH_SIZE,
                self::BLOCK_MILLISECONDS,
            );
            $messages = $response[self::STREAM] ?? [];

            if ($messages === []) {
                $position = '>';

                continue;
            }

            foreach ($messages as $id => $fields) {
                $handler($this->deserialize(json_decode($fields['strike'], true)));
                $this->redis->xAck(self::STREAM, self::GROUP, [$id]);
            }
        }
    }

    private function serialize(Strike $strike): array
    {
        return [
            'id' => $strike->id->value,
            'latitude' => $strike->coordinates->latitude,
            'longitude' => $strike->coordinates->longitude,
            'occurred_at' => $strike->occurredAt->format('Y-m-d\TH:i:s.uP'),
            'detections' => array_map(
                static fn (Detection $detection): array => [
                    'station_id' => $detection->stationId,
                    'latitude' => $detection->coordinates->latitude,
                    'longitude' => $detection->coordinates->longitude,
                    'time_offset_ns' => $detection->timeOffsetInNanoseconds,
                ],
                $strike->detections,
            ),
        ];
    }

    private function deserialize(array $data): Strike
    {
        return $this->strikes->reconstitute(
            $data['id'],
            $data['latitude'],
            $data['longitude'],
            new DateTimeImmutable($data['occurred_at']),
            $data['detections'],
        );
    }
}
