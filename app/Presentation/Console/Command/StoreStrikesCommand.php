<?php

declare(strict_types=1);

namespace App\Presentation\Console\Command;

use App\Application\UseCase\StoreStrike;
use App\Domain\Aggregate\Strike;
use App\Domain\Factory\StrikeFactory;
use DateTimeImmutable;
use Hyperf\Command\Command;
use Hyperf\Contract\ConfigInterface;
use Hyperf\Redis\Redis;
use Hyperf\Redis\RedisFactory;

final class StoreStrikesCommand extends Command
{
    protected ?string $name = 'strikes:store';

    private readonly Redis $redis;

    private readonly string $stream;

    private readonly string $group;

    private readonly string $consumer;

    private readonly int $batchSize;

    private readonly int $blockMilliseconds;

    public function __construct(
        RedisFactory $redisFactory,
        ConfigInterface $config,
        private readonly StrikeFactory $strikes,
        private readonly StoreStrike $storeStrike,
    ) {
        parent::__construct();

        $this->redis = $redisFactory->get($config->get('strike_queue.pool'));
        $this->stream = $config->get('strike_queue.stream');
        $this->group = $config->get('strike_queue.group');
        $this->consumer = $config->get('strike_queue.consumer');
        $this->batchSize = $config->get('strike_queue.batch_size');
        $this->blockMilliseconds = $config->get('strike_queue.block_milliseconds');
    }

    public function handle(): void
    {
        $this->redis->xGroup('CREATE', $this->stream, $this->group, '0', true);
        $position = '0';

        while (true) {
            $response = $this->redis->xReadGroup(
                $this->group,
                $this->consumer,
                [$this->stream => $position],
                $this->batchSize,
                $this->blockMilliseconds,
            );
            $messages = $response[$this->stream] ?? [];

            if ($messages === []) {
                $position = '>';

                continue;
            }

            foreach ($messages as $id => $fields) {
                $this->storeStrike->execute($this->deserialize(json_decode($fields['strike'], true)));
                $this->redis->xAck($this->stream, $this->group, [$id]);
            }
        }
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
