<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

final class Geohash
{
    private const ALPHABET = '0123456789bcdefghjkmnpqrstuvwxyz';

    private const PRECISIONS = [2, 3, 4, 5];

    public static function prefixes(float $latitude, float $longitude): array
    {
        $hash = self::encode($latitude, $longitude, max(self::PRECISIONS));

        return array_map(static fn (int $precision): string => substr($hash, 0, $precision), self::PRECISIONS);
    }

    public static function encode(float $latitude, float $longitude, int $precision): string
    {
        $low = [-180.0, -90.0];
        $high = [180.0, 90.0];
        $point = [$longitude, $latitude];
        $hash = '';
        $value = 0;

        for ($bit = 0; $bit < 5 * $precision; ++$bit) {
            $axis = $bit % 2;
            $middle = ($low[$axis] + $high[$axis]) / 2;
            if ($point[$axis] >= $middle) {
                $low[$axis] = $middle;
                $value = ($value << 1) | 1;
            } else {
                $high[$axis] = $middle;
                $value <<= 1;
            }

            if ($bit % 5 === 4) {
                $hash .= self::ALPHABET[$value];
                $value = 0;
            }
        }

        return $hash;
    }

    public static function cover(
        float $minLatitude,
        float $minLongitude,
        float $maxLatitude,
        float $maxLongitude,
        int $precision,
    ): array {
        $longitudeCells = 2 ** intdiv(5 * $precision + 1, 2);
        $latitudeCells = 2 ** intdiv(5 * $precision, 2);
        $width = 360 / $longitudeCells;
        $height = 180 / $latitudeCells;

        $firstColumn = (int) floor(($minLongitude + 180) / $width);
        $lastColumn = (int) floor(($maxLongitude + 180) / $width);
        if ($lastColumn < $firstColumn) {
            $lastColumn += $longitudeCells;
        }
        $firstRow = (int) floor(($minLatitude + 90) / $height);
        $lastRow = min((int) floor(($maxLatitude + 90) / $height), $latitudeCells - 1);

        $cells = [];
        for ($row = $firstRow; $row <= $lastRow; ++$row) {
            for ($column = $firstColumn; $column <= $lastColumn; ++$column) {
                $cells[] = self::encode(
                    -90 + ($row + 0.5) * $height,
                    -180 + ($column % $longitudeCells + 0.5) * $width,
                    $precision,
                );
            }
        }

        return $cells;
    }
}
