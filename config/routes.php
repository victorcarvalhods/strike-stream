<?php

declare(strict_types=1);
use App\Presentation\Http\Controller\HealthController;
use Hyperf\HttpServer\Router\Router;

Router::get('/health', [HealthController::class, 'show']);
