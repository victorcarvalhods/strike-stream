<?php

declare(strict_types=1);
use App\Presentation\Http\Controller\HealthController;
use App\Presentation\Http\Controller\StrikeController;
use Hyperf\HttpServer\Router\Router;

Router::get('/health', [HealthController::class, 'show']);

Router::addGroup('/v1', static function (): void {
    Router::post('/strikes', [StrikeController::class, 'store']);
});
