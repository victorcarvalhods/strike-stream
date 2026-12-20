<?php

declare(strict_types=1);

namespace App\Infrastructure\Blitzortung;

use App\Domain\Aggregate\Strike;
use App\Domain\Exception\InvalidCoordinates;
use App\Domain\Factory\StrikeFactory;
use App\Domain\Gateway\StrikeFeedInterface;
use DateTimeImmutable;
use Generator;
use Hyperf\Contract\ConfigInterface;
use Hyperf\Logger\LoggerFactory;
use Hyperf\WebSocketClient\Client;
use Hyperf\WebSocketClient\ClientFactory;
use Hyperf\WebSocketClient\CloseFrame;
use Hyperf\WebSocketClient\Exception\ConnectException;
use Hyperf\WebSocketClient\Frame;
use Psr\Log\LoggerInterface;

final class BlitzortungStrikeFeed implements StrikeFeedInterface
{
    private const SUBSCRIBE = '{"a":111}';

    private const RECEIVE_SLICE_SECONDS = 1.0;

    private readonly LoggerInterface $logger;

    private readonly array $hosts;

    private readonly float $pingInterval;

    private readonly float $pongTimeout;

    private readonly float $silenceTimeout;

    private readonly float $dedupWindow;

    private readonly float $reconnectDelay;

    public function __construct(
        private readonly ClientFactory $clients,
        private readonly StrikeFactory $strikes,
        private readonly LzwDecoder $decoder,
        ConfigInterface $config,
        LoggerFactory $loggerFactory,
    ) {
        $this->logger = $loggerFactory->get('blitzortung');
        $this->hosts = $config->get('blitzortung.hosts');
        $this->pingInterval = (float) $config->get('blitzortung.ping_interval');
        $this->pongTimeout = (float) $config->get('blitzortung.pong_timeout');
        $this->silenceTimeout = (float) $config->get('blitzortung.silence_timeout');
        $this->dedupWindow = (float) $config->get('blitzortung.dedup_window');
        $this->reconnectDelay = (float) $config->get('blitzortung.reconnect_delay');
    }

    public function strikes(): iterable
    {
        $seen = [];
        $index = 0;

        while (true) {
            $reason = yield from $this->session($this->hosts[$index], $seen);
            $index = ($index + 1) % count($this->hosts);
            $this->logger->warning('Switching Blitzortung host', ['reason' => $reason, 'host' => $this->hosts[$index]]);
            usleep((int) ($this->reconnectDelay * 1_000_000));
        }
    }

    private function session(string $host, array &$seen): Generator
    {
        try {
            $client = $this->clients->create($host, false);
        } catch (ConnectException) {
            return 'connect failed';
        }

        $this->logger->info('Connected to Blitzortung', ['host' => $host]);
        $reason = yield from $this->read($client, $seen);
        $client->close();

        return $reason;
    }

    private function read(Client $client, array &$seen): Generator
    {
        if (! $client->push(self::SUBSCRIBE)) {
            return 'subscribe failed';
        }

        $lastFrame = $lastPing = $lastStrike = microtime(true);

        while (true) {
            $now = microtime(true);
            $this->expire($seen, $now);

            if ($now - $lastPing >= $this->pingInterval) {
                if (! $client->push('', WEBSOCKET_OPCODE_PING)) {
                    return 'ping failed';
                }
                $lastPing = $now;
            }

            if ($now - $lastFrame >= $this->pongTimeout) {
                return 'no frame received';
            }

            if ($now - $lastStrike >= $this->silenceTimeout) {
                return 'no strike received';
            }

            $receiveStartedAt = microtime(true);
            $frame = $client->recv(self::RECEIVE_SLICE_SECONDS);

            if ($frame === false && microtime(true) - $receiveStartedAt < self::RECEIVE_SLICE_SECONDS / 2) {
                return 'receive failed';
            }

            if ($frame instanceof CloseFrame || $frame === '') {
                return 'connection closed';
            }

            if (! $frame instanceof Frame) {
                continue;
            }

            $lastFrame = microtime(true);
            $strike = $this->strike($frame->data, $seen, $lastFrame);

            if ($strike !== null) {
                $lastStrike = $lastFrame;
                yield $strike;
            }
        }
    }

    private function strike(string $payload, array &$seen, float $now): ?Strike
    {
        $message = json_decode($this->decoder->decode($payload), true);

        if (! $this->isValid($message)) {
            $this->logger->warning('Discarded invalid Blitzortung message');

            return null;
        }

        $key = $message['time'] . '|' . $message['lat'] . '|' . $message['lon'];

        if (isset($seen[$key])) {
            return null;
        }

        $seen[$key] = $now;

        try {
            return $this->strikes->create(
                (float) $message['lat'] + (float) ($message['latc'] ?? 0),
                (float) $message['lon'] + (float) ($message['lonc'] ?? 0),
                $this->occurredAt($message['time']),
                array_map(
                    static fn (array $signal): array => [
                        'station_id' => $signal['sta'],
                        'latitude' => (float) $signal['lat'],
                        'longitude' => (float) $signal['lon'],
                        'time_offset_ns' => $signal['time'],
                    ],
                    $message['sig'],
                ),
            );
        } catch (InvalidCoordinates) {
            $this->logger->warning('Discarded Blitzortung message with invalid coordinates');

            return null;
        }
    }

    private function isValid(mixed $message): bool
    {
        if (
            ! is_array($message)
            || ! is_int($message['time'] ?? null)
            || ! is_numeric($message['lat'] ?? null)
            || ! is_numeric($message['lon'] ?? null)
            || ! is_array($message['sig'] ?? null)
        ) {
            return false;
        }

        foreach ($message['sig'] as $signal) {
            if (
                ! is_array($signal)
                || ! is_int($signal['sta'] ?? null)
                || ! is_int($signal['time'] ?? null)
                || ! is_numeric($signal['lat'] ?? null)
                || ! is_numeric($signal['lon'] ?? null)
            ) {
                return false;
            }
        }

        return true;
    }

    private function occurredAt(int $nanoseconds): DateTimeImmutable
    {
        return DateTimeImmutable::createFromFormat('U.u', sprintf(
            '%d.%06d',
            intdiv($nanoseconds, 1_000_000_000),
            intdiv($nanoseconds % 1_000_000_000, 1000),
        ));
    }

    private function expire(array &$seen, float $now): void
    {
        $cutoff = $now - $this->dedupWindow;

        while (($key = array_key_first($seen)) !== null && $seen[$key] <= $cutoff) {
            unset($seen[$key]);
        }
    }
}
