<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Presentation;

use App\Presentation\Http\Exception\Handler\AppExceptionHandler;
use App\Presentation\Http\Response\ErrorResponse;
use Hyperf\HttpMessage\Exception\HttpException;
use Hyperf\HttpMessage\Server\Response as ServerResponse;
use Hyperf\HttpServer\Response;
use Hyperf\Logger\LoggerFactory;
use Mockery;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;

final class AppExceptionHandlerTest extends TestCase
{
    private TestHandler $log;

    protected function setUp(): void
    {
        $this->log = new TestHandler();
    }

    public function testUnexpectedErrorIsLoggedWithoutExposingDetails(): void
    {
        [$status, $body] = $this->handle(new RuntimeException('database-secret'));

        self::assertSame(500, $status);
        self::assertStringNotContainsString('database-secret', $body);
        self::assertSame('internal_error', json_decode($body, true)['error']['code']);
        self::assertSame('database-secret', $this->log->getRecords()[0]->context['message']);
    }

    #[TestWith([404, 'not_found'])]
    #[TestWith([405, 'method_not_allowed'])]
    #[TestWith([400, 'http_error'])]
    public function testHttpErrorKeepsStatusAndIsNotLogged(int $expectedStatus, string $code): void
    {
        [$status, $body] = $this->handle(new HttpException($expectedStatus));

        self::assertSame($expectedStatus, $status);
        self::assertSame($code, json_decode($body, true)['error']['code']);
        self::assertSame([], $this->log->getRecords());
    }

    private function handle(Throwable $throwable): array
    {
        $loggerFactory = Mockery::mock(LoggerFactory::class);
        $loggerFactory->allows('get')->andReturn(new Logger('test', [$this->log]));
        $handler = new AppExceptionHandler($loggerFactory, new ErrorResponse(new Response(new ServerResponse())));

        $response = $handler->handle($throwable, new ServerResponse());

        return [$response->getStatusCode(), (string) $response->getBody()];
    }
}
