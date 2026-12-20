<?php

declare(strict_types=1);

namespace App\Presentation\Http\Exception\Handler;

use App\Presentation\Http\Response\ErrorResponse;
use Hyperf\ExceptionHandler\ExceptionHandler;
use Hyperf\HttpMessage\Exception\HttpException;
use Hyperf\Logger\LoggerFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Throwable;

final class AppExceptionHandler extends ExceptionHandler
{
    private readonly LoggerInterface $logger;

    public function __construct(LoggerFactory $loggerFactory, private readonly ErrorResponse $errorResponse)
    {
        $this->logger = $loggerFactory->get('default');
    }

    public function handle(Throwable $throwable, ResponseInterface $response): ResponseInterface
    {
        $status = $throwable instanceof HttpException ? $throwable->getStatusCode() : 500;

        if ($status === 500) {
            $this->logger->error('Unhandled exception', [
                'exception' => $throwable::class,
                'message' => $throwable->getMessage(),
                'file' => $throwable->getFile(),
                'line' => $throwable->getLine(),
            ]);
        }

        [$code, $message] = match ($status) {
            404 => ['not_found', 'Rota não encontrada.'],
            405 => ['method_not_allowed', 'Método não permitido.'],
            500 => ['internal_error', 'Erro interno do servidor.'],
            default => ['http_error', 'Requisição inválida.'],
        };

        return $this->errorResponse->make($status, $code, $message);
    }

    public function isValid(Throwable $throwable): bool
    {
        return true;
    }
}
