<?php

declare(strict_types=1);

namespace App\Presentation\Http\Resource;

use App\Domain\Aggregate\Strike;
use DateTimeZone;

final class StrikeResource
{
    public static function toArray(Strike $strike): array
    {
        return [
            'id' => $strike->id->value,
            'latitude' => $strike->latitude,
            'longitude' => $strike->longitude,
            'occurred_at' => $strike->occurredAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.v\Z'),
        ];
    }
}
