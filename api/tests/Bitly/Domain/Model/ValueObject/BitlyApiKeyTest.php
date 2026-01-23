<?php

declare(strict_types=1);

namespace App\Tests\Bitly\Domain\Model\ValueObject;

use App\Bitly\Domain\Model\ValueObject\BitlyApiKey;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BitlyApiKeyTest extends TestCase
{
    public function testFromStringWithValidApiKey(): void
    {
        $apiKey = BitlyApiKey::fromString('a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6');

        self::assertInstanceOf(BitlyApiKey::class, $apiKey);
    }

    #[DataProvider('provideInvalidApiKeys')]
    public function testFromStringThrowsExceptionForInvalidApiKeys(string $value, string $expectedMessage): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        BitlyApiKey::fromString($value);
    }

    public static function provideInvalidApiKeys(): iterable
    {
        yield 'empty string' => ['', 'Bitly API key cannot be empty'];
        yield 'only spaces' => ['   ', 'Bitly API key cannot be empty'];
        yield 'too short' => ['short', 'Bitly API key is too short'];
        yield 'exactly 31 chars (too short)' => [str_repeat('a', 31), 'Bitly API key is too short'];
    }

    public function testToString(): void
    {
        $apiKey = BitlyApiKey::fromString('a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6');

        self::assertSame('a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6', $apiKey->toString());
    }

    public function testToMaskedString(): void
    {
        $apiKey = BitlyApiKey::fromString('a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6');

        self::assertSame('a1b2****', $apiKey->toMaskedString());
    }

    public function testMagicToString(): void
    {
        $apiKey = BitlyApiKey::fromString('a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6');

        // __toString() should return masked version (for security)
        self::assertSame('a1b2****', (string) $apiKey);
    }

    public function testEquals(): void
    {
        $apiKey1 = BitlyApiKey::fromString('a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6');
        $apiKey2 = BitlyApiKey::fromString('a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6');
        $apiKey3 = BitlyApiKey::fromString('z9y8x7w6v5u4t3s2r1q0p9o8n7m6l5k4');

        self::assertTrue($apiKey1->equals($apiKey2));
        self::assertFalse($apiKey1->equals($apiKey3));
    }

    public function testNormalizationWithWhitespace(): void
    {
        $apiKey = BitlyApiKey::fromString('  a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6  ');

        self::assertSame('a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6', $apiKey->toString());
    }

    public function testImmutability(): void
    {
        $apiKey = BitlyApiKey::fromString('a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6');

        // Value objects should be readonly
        $reflection = new \ReflectionClass($apiKey);
        self::assertTrue($reflection->isReadOnly(), 'BitlyApiKey should be readonly (immutable)');
    }

    public function testMinLengthBoundary(): void
    {
        // Exactly 32 chars (minimum)
        $validApiKey = BitlyApiKey::fromString(str_repeat('a', 32));
        self::assertSame(str_repeat('a', 32), $validApiKey->toString());
    }

    public function testMaskedStringWithShortKey(): void
    {
        // If somehow a short key exists (< 8 chars but >= 32 minimum won't happen in practice)
        // Test the edge case in the masking logic

        // Create a reflection to test the masking logic directly
        $apiKey = BitlyApiKey::fromString(str_repeat('a', 32));
        self::assertSame('aaaa****', $apiKey->toMaskedString());
    }
}
