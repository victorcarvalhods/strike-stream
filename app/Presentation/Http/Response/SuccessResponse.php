<?php

declare(strict_types=1);

namespace App\Presentation\Http\Response;

use Hyperf\HttpServer\Contract\ResponseInterface;
use Psr\Http\Message\ResponseInterface as PsrResponse;
use stdClass;

final class SuccessResponse
{
    public function __construct(private readonly ResponseInterface $response)
    {
    }

    public function make(int $status, array $data): PsrResponse
    {
        return $this->response->json([
            'data' => $data,
            'error' => null,
            'meta' => new stdClass(),
        ])->withStatus($status);
    }
}
