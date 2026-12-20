<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Infrastructure;

use App\Infrastructure\Blitzortung\LzwDecoder;
use PHPUnit\Framework\TestCase;

final class LzwDecoderTest extends TestCase
{
    public function testDecodesCapturedFrame(): void
    {
        $compressed = base64_decode(file_get_contents(__DIR__ . '/../../../Fixtures/blitzortung/strike-frame.b64'));

        self::assertStringStartsWith(
            '{"time":1797796946273513200,"lat":34.330354,"lon":-55.358574,',
            (new LzwDecoder())->decode($compressed),
        );
    }

    public function testReusesEntryThatIsNotYetInDictionary(): void
    {
        self::assertSame('aaaa', (new LzwDecoder())->decode("a\u{0100}a"));
    }

    public function testReusesDictionaryEntry(): void
    {
        self::assertSame('abab', (new LzwDecoder())->decode("ab\u{0100}"));
    }

    public function testEmptyInputDecodesToEmptyString(): void
    {
        self::assertSame('', (new LzwDecoder())->decode(''));
    }
}
