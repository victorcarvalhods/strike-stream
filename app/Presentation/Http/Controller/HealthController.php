<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller;

use App\Application\UseCase\CheckHealth;
use Hyperf\HttpServer\Contract\ResponseInterface;
use Psr\Http\Message\ResponseInterface as PsrResponse;

final class HealthController
{
    public function __construct(
        private readonly CheckHealth $checkHealth,
        private readonly ResponseInterface $response,
    ) {
    }

    public function show(): PsrResponse
    {
        $checks = $this->checkHealth->execute();

        return $this->response->json($checks)->withStatus(in_array(false, $checks, true) ? 503 : 200);
    }
}
