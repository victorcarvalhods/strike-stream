<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller;

use App\Application\UseCase\StoreStrike;
use App\Presentation\Http\Request\StoreStrikeRequest;
use App\Presentation\Http\Resource\StrikeResource;
use App\Presentation\Http\Response\SuccessResponse;
use DateTimeImmutable;
use Psr\Http\Message\ResponseInterface as PsrResponse;

final class StrikeController
{
    public function __construct(
        private readonly StoreStrike $storeStrike,
        private readonly SuccessResponse $response,
    ) {
    }

    public function store(StoreStrikeRequest $request): PsrResponse
    {
        $data = $request->validated();
        $strike = $this->storeStrike->execute(
            (float) $data['latitude'],
            (float) $data['longitude'],
            new DateTimeImmutable($data['occurred_at']),
        );

        return $this->response->make(201, StrikeResource::toArray($strike));
    }
}
