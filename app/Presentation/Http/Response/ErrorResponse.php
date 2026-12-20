<?php

declare(strict_types=1);

namespace App\Presentation\Http\Response;

use Hyperf\HttpServer\Contract\ResponseInterface;
use Psr\Http\Message\ResponseInterface as PsrResponse;
use stdClass;

final class ErrorResponse
{
    public function __construct(private readonly ResponseInterface $response)
    {
    }

    public function make(int $status, string $code, string $message, array $details = []): PsrResponse
    {
        return $this->response->json([
            'data' => null,
            'error' => ['code' => $code, 'message' => $message, 'details' => (object) $details],
            'meta' => new stdClass(),
        ])->withStatus($status);
    }
}
