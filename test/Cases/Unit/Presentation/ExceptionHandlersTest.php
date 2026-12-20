<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Presentation;

use App\Domain\Exception\InvalidCoordinates;
use App\Presentation\Http\Exception\Handler\InvalidCoordinatesHandler;
use App\Presentation\Http\Exception\Handler\ValidationExceptionHandler;
use App\Presentation\Http\Response\ErrorResponse;
use Hyperf\HttpMessage\Server\Response as ServerResponse;
use Hyperf\HttpServer\Response;
use Hyperf\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ExceptionHandlersTest extends TestCase
{
    public function testInvalidCoordinatesBecomeUnprocessableEntity(): void
    {
        $handler = new InvalidCoordinatesHandler(new ErrorResponse(new Response(new ServerResponse())));

        $response = $handler->handle(new InvalidCoordinates(), new ServerResponse());

        self::assertSame(422, $response->getStatusCode());
        self::assertTrue($handler->isPropagationStopped());
        self::assertSame('invalid_coordinates', json_decode((string) $response->getBody(), true)['error']['code']);
        self::assertTrue($handler->isValid(new InvalidCoordinates()));
        self::assertFalse($handler->isValid(new RuntimeException()));
    }

    public function testValidationErrorsBecomeUnprocessableEntityWithDetails(): void
    {
        $exception = Mockery::mock(ValidationException::class);
        $exception->allows('errors')->andReturn(['latitude' => ['The latitude field is required.']]);
        $handler = new ValidationExceptionHandler(new ErrorResponse(new Response(new ServerResponse())));

        $response = $handler->handle($exception, new ServerResponse());
        $body = json_decode((string) $response->getBody(), true);

        self::assertSame(422, $response->getStatusCode());
        self::assertTrue($handler->isPropagationStopped());
        self::assertSame('validation_failed', $body['error']['code']);
        self::assertSame(['latitude' => ['The latitude field is required.']], $body['error']['details']);
        self::assertTrue($handler->isValid($exception));
        self::assertFalse($handler->isValid(new RuntimeException()));
    }
}
