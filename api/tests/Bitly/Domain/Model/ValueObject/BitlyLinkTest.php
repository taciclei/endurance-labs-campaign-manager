<?php

declare(strict_types=1);

namespace App\Tests\Bitly\Domain\Model\ValueObject;

use App\Bitly\Domain\Model\ValueObject\BitlyLink;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BitlyLinkTest extends TestCase
{
    #[DataProvider('provideValidBitlinks')]
    public function testFromStringWithValidBitlinks(string $value, string $expectedShortForm): void
    {
        $bitlink = BitlyLink::fromString($value);

        self::assertSame($expectedShortForm, $bitlink->toShortForm());
    }

    public static function provideValidBitlinks(): iterable
    {
        yield 'short form bit.ly' => ['bit.ly/abc123', 'bit.ly/abc123'];
        yield 'https bit.ly' => ['https://bit.ly/abc123', 'bit.ly/abc123'];
        yield 'http bit.ly' => ['http://bit.ly/abc123', 'bit.ly/abc123'];
        yield 'j.mp domain' => ['j.mp/short', 'j.mp/short'];
        yield 'https j.mp' => ['https://j.mp/short', 'j.mp/short'];
        yield 'with dashes' => ['bit.ly/test-link', 'bit.ly/test-link'];
        yield 'with underscores' => ['bit.ly/test_link', 'bit.ly/test_link'];
        yield 'mixed case' => ['bit.ly/AbC123XyZ', 'bit.ly/AbC123XyZ'];
    }

    #[DataProvider('provideInvalidBitlinks')]
    public function testFromStringThrowsExceptionForInvalidBitlinks(string $value, string $expectedMessage): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        BitlyLink::fromString($value);
    }

    public static function provideInvalidBitlinks(): iterable
    {
        yield 'empty string' => ['', 'Bitlink cannot be empty'];
        yield 'only spaces' => ['   ', 'Bitlink cannot be empty'];
        yield 'invalid domain' => ['example.com/abc', 'Invalid Bitlink format'];
        yield 'missing path' => ['bit.ly/', 'Invalid Bitlink format'];
        yield 'invalid characters' => ['bit.ly/abc@123', 'Invalid Bitlink format'];
        yield 'with spaces' => ['bit.ly/abc 123', 'Invalid Bitlink format'];
    }

    public function testToFullUrl(): void
    {
        $bitlink1 = BitlyLink::fromString('bit.ly/abc123');
        self::assertSame('https://bit.ly/abc123', $bitlink1->toFullUrl());

        $bitlink2 = BitlyLink::fromString('https://bit.ly/xyz789');
        self::assertSame('https://bit.ly/xyz789', $bitlink2->toFullUrl());

        $bitlink3 = BitlyLink::fromString('http://bit.ly/test');
        self::assertSame('http://bit.ly/test', $bitlink3->toFullUrl());
    }

    public function testGetId(): void
    {
        $bitlink = BitlyLink::fromString('bit.ly/abc123xyz');

        self::assertSame('abc123xyz', $bitlink->getId());
    }

    public function testGetIdWithHttps(): void
    {
        $bitlink = BitlyLink::fromString('https://bit.ly/test-link');

        self::assertSame('test-link', $bitlink->getId());
    }

    public function testGetDomain(): void
    {
        $bitlink1 = BitlyLink::fromString('bit.ly/abc123');
        self::assertSame('bit.ly', $bitlink1->getDomain());

        $bitlink2 = BitlyLink::fromString('j.mp/short');
        self::assertSame('j.mp', $bitlink2->getDomain());
    }

    public function testToString(): void
    {
        $bitlink = BitlyLink::fromString('bit.ly/abc123');

        self::assertSame('bit.ly/abc123', $bitlink->toString());
        self::assertSame('bit.ly/abc123', (string) $bitlink);
    }

    public function testEquals(): void
    {
        $bitlink1 = BitlyLink::fromString('bit.ly/abc123');
        $bitlink2 = BitlyLink::fromString('bit.ly/abc123');
        $bitlink3 = BitlyLink::fromString('https://bit.ly/abc123'); // Same, different format
        $bitlink4 = BitlyLink::fromString('bit.ly/xyz789'); // Different

        self::assertTrue($bitlink1->equals($bitlink2));
        self::assertTrue($bitlink1->equals($bitlink3)); // Should be equal (same short form)
        self::assertFalse($bitlink1->equals($bitlink4));
    }

    public function testNormalizationWithWhitespace(): void
    {
        $bitlink = BitlyLink::fromString('  bit.ly/abc123  ');

        self::assertSame('bit.ly/abc123', $bitlink->toShortForm());
    }

    public function testImmutability(): void
    {
        $bitlink = BitlyLink::fromString('bit.ly/abc123');

        // Value objects should be readonly
        $reflection = new \ReflectionClass($bitlink);
        self::assertTrue($reflection->isReadOnly(), 'BitlyLink should be readonly (immutable)');
    }
}
