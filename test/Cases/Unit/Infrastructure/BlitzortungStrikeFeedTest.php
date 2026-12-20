<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Infrastructure;

use App\Domain\Factory\StrikeFactory;
use App\Domain\Factory\UuidFactory;
use App\Infrastructure\Blitzortung\BlitzortungStrikeFeed;
use App\Infrastructure\Blitzortung\LzwDecoder;
use App\Infrastructure\Uuid\RamseyUuidGenerator;
use Hyperf\Config\Config;
use Hyperf\Logger\LoggerFactory;
use Hyperf\Process\ProcessManager;
use Hyperf\WebSocketClient\Client;
use Hyperf\WebSocketClient\ClientFactory;
use Hyperf\WebSocketClient\Exception\ConnectException;
use Hyperf\WebSocketClient\Frame;
use Mockery;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Swoole\WebSocket\Frame as SwooleFrame;

final class BlitzortungStrikeFeedTest extends TestCase
{
    private const FIRST_HOST = 'wss://ws1.blitzortung.org:443/';

    private const SECOND_HOST = 'wss://ws2.blitzortung.org:443/';

    private const SUBSCRIBE = '{"a":111}';

    private const STRIKE = '{"time":1797796946273513200,"lat":34.330354,"lon":-55.358574,"latc":0.25,"lonc":-0.5,"sig":[{"sta":982,"time":6115204,"lat":41.989616,"lon":-73.993523}]}';

    private const LATER_STRIKE = '{"time":1797796946373513200,"lat":10.0,"lon":20.0,"sig":[]}';

    private array $pushes = [];

    protected function setUp(): void
    {
        ProcessManager::setRunning(true);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        ProcessManager::setRunning(false);
    }

    public function testConvertsMessageIntoStrike(): void
    {
        $feed = $this->feed($this->clients([self::FIRST_HOST => $this->client([self::STRIKE])]));

        [$strike] = iterator_to_array($feed->strikes(), false);

        self::assertSame('1797796946.273513', $strike->occurredAt->format('U.u'));
        self::assertSame('+00:00', $strike->occurredAt->format('P'));
        self::assertEqualsWithDelta(34.580354, $strike->coordinates->latitude, 0.000001);
        self::assertEqualsWithDelta(-55.858574, $strike->coordinates->longitude, 0.000001);
        self::assertCount(1, $strike->detections);
        self::assertSame(982, $strike->detections[0]->stationId);
        self::assertSame(6115204, $strike->detections[0]->timeOffsetInNanoseconds);
        self::assertEqualsWithDelta(41.989616, $strike->detections[0]->coordinates->latitude, 0.000001);
    }

    public function testEmitsEachStrikeOnceAcrossDuplicatesAndReconnects(): void
    {
        $feed = $this->feed($this->clients([
            self::FIRST_HOST => $this->client([self::STRIKE, self::STRIKE, '']),
            self::SECOND_HOST => $this->client([self::STRIKE, self::LATER_STRIKE]),
        ]));

        $times = array_map(
            static fn ($strike): string => $strike->occurredAt->format('U.u'),
            iterator_to_array($feed->strikes(), false),
        );

        self::assertSame(['1797796946.273513', '1797796946.373513'], $times);
    }

    public function testDiscardsInvalidMessages(): void
    {
        $feed = $this->feed($this->clients([self::FIRST_HOST => $this->client([
            'not json',
            '{"lat":1,"lon":2,"sig":[]}',
            '{"time":1,"lat":95,"lon":2,"sig":[]}',
            '{"time":1,"lat":1,"lon":2,"sig":[{"sta":"x"}]}',
            self::LATER_STRIKE,
        ])]));

        $times = array_map(
            static fn ($strike): string => $strike->occurredAt->format('U.u'),
            iterator_to_array($feed->strikes(), false),
        );

        self::assertSame(['1797796946.373513'], $times);
    }

    public function testSubscribesAfterConnecting(): void
    {
        $feed = $this->feed($this->clients([self::FIRST_HOST => $this->client([self::STRIKE])]));

        iterator_to_array($feed->strikes(), false);

        self::assertSame([self::SUBSCRIBE, WEBSOCKET_OPCODE_TEXT], $this->pushes[0]);
    }

    public function testSendsPingWhenIntervalPasses(): void
    {
        $feed = $this->feed(
            $this->clients([self::FIRST_HOST => $this->client([self::STRIKE])]),
            ['ping_interval' => 0],
        );

        iterator_to_array($feed->strikes(), false);

        self::assertContains(['', WEBSOCKET_OPCODE_PING], $this->pushes);
    }

    public function testSwitchesHostWhenConnectionFails(): void
    {
        $factory = Mockery::mock(ClientFactory::class);
        $factory->shouldReceive('create')->with(self::FIRST_HOST, false)->once()->andThrow(new ConnectException('down'));
        $factory->shouldReceive('create')->with(self::SECOND_HOST, false)->once()->andReturn($this->client([self::LATER_STRIKE]));

        $strikes = iterator_to_array($this->feed($factory)->strikes(), false);

        self::assertCount(1, $strikes);
    }

    public function testSwitchesHostWhenNoFrameArrivesWithinPongTimeout(): void
    {
        $first = Mockery::mock(Client::class);
        $first->shouldReceive('push')->with(self::SUBSCRIBE)->once()->andReturn(true);
        $first->shouldReceive('close')->andReturn(true);
        $first->shouldNotReceive('recv');

        $second = Mockery::mock(Client::class);
        $second->shouldReceive('push')->with(self::SUBSCRIBE)->once()->andReturnUsing(function (): bool {
            ProcessManager::setRunning(false);

            return true;
        });
        $second->shouldReceive('close')->andReturn(true);

        $strikes = iterator_to_array(
            $this->feed($this->clients([self::FIRST_HOST => $first, self::SECOND_HOST => $second]), ['pong_timeout' => 0])->strikes(),
            false,
        );

        self::assertSame([], $strikes);
    }

    public function testSwitchesHostWhenNoStrikeArrivesWithinSilenceTimeout(): void
    {
        $first = Mockery::mock(Client::class);
        $first->shouldReceive('push')->with(self::SUBSCRIBE)->once()->andReturn(true);
        $first->shouldReceive('close')->andReturn(true);
        $first->shouldNotReceive('recv');

        $second = Mockery::mock(Client::class);
        $second->shouldReceive('push')->with(self::SUBSCRIBE)->once()->andReturnUsing(function (): bool {
            ProcessManager::setRunning(false);

            return true;
        });
        $second->shouldReceive('close')->andReturn(true);

        $strikes = iterator_to_array(
            $this->feed($this->clients([self::FIRST_HOST => $first, self::SECOND_HOST => $second]), ['silence_timeout' => 0])->strikes(),
            false,
        );

        self::assertSame([], $strikes);
    }

    private function feed(ClientFactory $clients, array $settings = []): BlitzortungStrikeFeed
    {
        $config = new Config(['blitzortung' => array_replace([
            'hosts' => [self::FIRST_HOST, self::SECOND_HOST],
            'ping_interval' => 10,
            'pong_timeout' => 30,
            'silence_timeout' => 60,
            'dedup_window' => 600,
            'reconnect_delay' => 0,
        ], $settings)]);

        $loggerFactory = Mockery::mock(LoggerFactory::class);
        $loggerFactory->shouldReceive('get')->andReturn(new NullLogger());

        return new BlitzortungStrikeFeed(
            $clients,
            new StrikeFactory(new UuidFactory(new RamseyUuidGenerator())),
            new LzwDecoder(),
            $config,
            $loggerFactory,
        );
    }

    private function clients(array $clientsByHost): ClientFactory
    {
        $factory = Mockery::mock(ClientFactory::class);

        foreach ($clientsByHost as $host => $client) {
            $factory->shouldReceive('create')->with($host, false)->once()->andReturn($client);
        }

        return $factory;
    }

    private function client(array $incoming): Client
    {
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('push')->andReturnUsing(function (string $data, int $opcode = WEBSOCKET_OPCODE_TEXT): bool {
            $this->pushes[] = [$data, $opcode];

            return true;
        });
        $client->shouldReceive('close')->andReturn(true);
        $client->shouldReceive('recv')->andReturnUsing(function () use (&$incoming): mixed {
            if ($incoming === []) {
                ProcessManager::setRunning(false);

                return false;
            }

            $next = array_shift($incoming);

            return $next === '' ? '' : $this->frame($next);
        });

        return $client;
    }

    private function frame(string $payload): Frame
    {
        $frame = new SwooleFrame();
        $frame->finish = true;
        $frame->opcode = WEBSOCKET_OPCODE_TEXT;
        $frame->data = $payload;

        return new Frame($frame);
    }
}
