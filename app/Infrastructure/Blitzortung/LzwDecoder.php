<?php

declare(strict_types=1);

namespace App\Infrastructure\Blitzortung;

final class LzwDecoder
{
    private const FIRST_DYNAMIC_CODE = 256;

    public function decode(string $input): string
    {
        $characters = mb_str_split($input, 1, 'UTF-8');
        $previous = array_shift($characters);

        if ($previous === null) {
            return '';
        }

        $output = $previous;
        $dictionary = [];

        foreach ($characters as $character) {
            $code = mb_ord($character, 'UTF-8');

            if ($code < self::FIRST_DYNAMIC_CODE) {
                $entry = $character;
            } elseif (isset($dictionary[$code])) {
                $entry = $dictionary[$code];
            } else {
                $entry = $previous . mb_substr($previous, 0, 1, 'UTF-8');
            }

            $output .= $entry;
            $dictionary[self::FIRST_DYNAMIC_CODE + count($dictionary)] = $previous . mb_substr($entry, 0, 1, 'UTF-8');
            $previous = $entry;
        }

        return $output;
    }
}
