<?php

declare(strict_types=1);

namespace App\Presentation\Http\Exception\Handler;

use App\Presentation\Http\Response\ErrorResponse;
use Hyperf\ExceptionHandler\ExceptionHandler;
use Hyperf\Validation\ValidationException;
use Psr\Http\Message\ResponseInterface;
use Throwable;

final class ValidationExceptionHandler extends ExceptionHandler
{
    public function __construct(private readonly ErrorResponse $errorResponse)
    {
    }

    public function handle(Throwable $throwable, ResponseInterface $response): ResponseInterface
    {
        $this->stopPropagation();

        return $this->errorResponse->make(422, 'validation_failed', 'Dados inválidos.', $throwable->errors());
    }

    public function isValid(Throwable $throwable): bool
    {
        return $throwable instanceof ValidationException;
    }
}
