<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Domain\Aggregate\Strike;
use App\Domain\Gateway\StrikeQueueInterface;
use App\Domain\ValueObject\Detection;
use Hyperf\Contract\ConfigInterface;
use Hyperf\Redis\Redis;
use Hyperf\Redis\RedisFactory;

final class RedisStrikeQueue implements StrikeQueueInterface
{
    private readonly Redis $redis;

    private readonly string $stream;

    private readonly int $maxLength;

    public function __construct(RedisFactory $redisFactory, ConfigInterface $config)
    {
        $this->redis = $redisFactory->get($config->get('strike_queue.pool'));
        $this->stream = $config->get('strike_queue.stream');
        $this->maxLength = $config->get('strike_queue.max_length');
    }

    public function push(Strike $strike): void
    {
        $this->redis->xAdd(
            $this->stream,
            '*',
            ['strike' => json_encode($this->serialize($strike))],
            $this->maxLength,
            true,
        );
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
}
