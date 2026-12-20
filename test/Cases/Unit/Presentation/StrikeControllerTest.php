<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Presentation;

use App\Application\UseCase\StoreStrike;
use App\Domain\Aggregate\Strike;
use App\Domain\Factory\StrikeFactory;
use App\Domain\Factory\UuidFactory;
use App\Domain\Repository\StrikeRepositoryInterface;
use App\Presentation\Http\Controller\StrikeController;
use App\Presentation\Http\Request\StoreStrikeRequest;
use App\Presentation\Http\Response\SuccessResponse;
use Hyperf\HttpMessage\Server\Response as ServerResponse;
use Hyperf\HttpServer\Response;
use Mockery;
use PHPUnit\Framework\TestCase;

final class StrikeControllerTest extends TestCase
{
    public function testStoresStrikeAndReturnsItInUtcWithMilliseconds(): void
    {
        $request = Mockery::mock(StoreStrikeRequest::class);
        $request->allows('validated')->andReturn([
            'latitude' => -23.55,
            'longitude' => -46.63,
            'occurred_at' => '2026-12-20T14:13:51.222-03:00',
        ]);
        $repository = new class implements StrikeRepositoryInterface {
            public function save(Strike $strike): void
            {
            }
        };
        $controller = new StrikeController(
            new StoreStrike($repository, new StrikeFactory(new UuidFactory())),
            new SuccessResponse(new Response(new ServerResponse())),
        );

        $response = $controller->store($request);
        $body = json_decode((string) $response->getBody(), true);

        self::assertSame(201, $response->getStatusCode());
        self::assertNull($body['error']);
        self::assertSame(-23.55, $body['data']['latitude']);
        self::assertSame(-46.63, $body['data']['longitude']);
        self::assertSame('2026-12-20T17:13:51.222Z', $body['data']['occurred_at']);
    }
}
