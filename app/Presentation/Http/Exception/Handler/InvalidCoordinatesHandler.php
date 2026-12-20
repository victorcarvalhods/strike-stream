<?php

declare(strict_types=1);

namespace App\Presentation\Http\Exception\Handler;

use App\Domain\Exception\InvalidCoordinates;
use App\Presentation\Http\Response\ErrorResponse;
use Hyperf\ExceptionHandler\ExceptionHandler;
use Psr\Http\Message\ResponseInterface;
use Throwable;

final class InvalidCoordinatesHandler extends ExceptionHandler
{
    public function __construct(private readonly ErrorResponse $errorResponse)
    {
    }

    public function handle(Throwable $throwable, ResponseInterface $response): ResponseInterface
    {
        $this->stopPropagation();

        return $this->errorResponse->make(422, 'invalid_coordinates', 'Coordenada fora da faixa.');
    }

    public function isValid(Throwable $throwable): bool
    {
        return $throwable instanceof InvalidCoordinates;
    }
}
