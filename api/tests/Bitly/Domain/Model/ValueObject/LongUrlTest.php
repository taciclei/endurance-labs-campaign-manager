<?php

declare(strict_types=1);

namespace App\Tests\Bitly\Domain\Model\ValueObject;

use App\Bitly\Domain\Model\ValueObject\LongUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LongUrlTest extends TestCase
{
    #[DataProvider('provideValidUrls')]
    public function testFromStringWithValidUrls(string $value): void
    {
        $longUrl = LongUrl::fromString($value);

        self::assertSame(trim($value), $longUrl->toString());
    }

    public static function provideValidUrls(): iterable
    {
        yield 'https simple' => ['https://example.com'];
        yield 'http simple' => ['http://example.com'];
        yield 'with path' => ['https://example.com/path/to/page'];
        yield 'with query string' => ['https://example.com?param=value&foo=bar'];
        yield 'with fragment' => ['https://example.com#section'];
        yield 'complex url' => ['https://example.com/path?param=value#section'];
        yield 'with port' => ['https://example.com:8080/path'];
        yield 'subdomain' => ['https://sub.example.com/page'];
    }

    #[DataProvider('provideInvalidUrls')]
    public function testFromStringThrowsExceptionForInvalidUrls(string $value, string $expectedMessage): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/' . preg_quote($expectedMessage, '/') . '/');

        LongUrl::fromString($value);
    }

    public static function provideInvalidUrls(): iterable
    {
        yield 'empty string' => ['', 'URL cannot be empty'];
        yield 'only spaces' => ['   ', 'URL cannot be empty'];
        yield 'no protocol' => ['example.com', 'URL must start with http:// or https://'];
        yield 'ftp protocol' => ['ftp://example.com', 'URL must start with http:// or https://'];
        yield 'malformed' => ['https:/example.com', 'URL must start with http:// or https://'];
        yield 'invalid format' => ['https://invalid url.com', 'Invalid URL format'];
        yield 'too long' => [
            'https://example.com/' . str_repeat('a', 2048),
            'URL is too long',
        ];
    }

    public function testGetDomain(): void
    {
        $longUrl1 = LongUrl::fromString('https://example.com/path');
        self::assertSame('example.com', $longUrl1->getDomain());

        $longUrl2 = LongUrl::fromString('https://sub.example.com/path');
        self::assertSame('sub.example.com', $longUrl2->getDomain());

        $longUrl3 = LongUrl::fromString('http://example.com:8080/path');
        self::assertSame('example.com', $longUrl3->getDomain());
    }

    public function testIsSecure(): void
    {
        $httpsUrl = LongUrl::fromString('https://example.com');
        self::assertTrue($httpsUrl->isSecure());

        $httpUrl = LongUrl::fromString('http://example.com');
        self::assertFalse($httpUrl->isSecure());
    }

    public function testToString(): void
    {
        $longUrl = LongUrl::fromString('https://example.com/path');

        self::assertSame('https://example.com/path', $longUrl->toString());
        self::assertSame('https://example.com/path', (string) $longUrl);
    }

    public function testEquals(): void
    {
        $url1 = LongUrl::fromString('https://example.com/path');
        $url2 = LongUrl::fromString('https://example.com/path');
        $url3 = LongUrl::fromString('https://example.com/other');

        self::assertTrue($url1->equals($url2));
        self::assertFalse($url1->equals($url3));
    }

    public function testNormalizationWithWhitespace(): void
    {
        $longUrl = LongUrl::fromString('  https://example.com/path  ');

        self::assertSame('https://example.com/path', $longUrl->toString());
    }

    public function testImmutability(): void
    {
        $longUrl = LongUrl::fromString('https://example.com');

        // Value objects should be readonly
        $reflection = new \ReflectionClass($longUrl);
        self::assertTrue($reflection->isReadOnly(), 'LongUrl should be readonly (immutable)');
    }

    public function testMaxLength(): void
    {
        // Test URL at exactly max length (2048 chars)
        $longPath = str_repeat('a', 2048 - strlen('https://example.com/'));
        $maxLengthUrl = 'https://example.com/' . $longPath;

        $longUrl = LongUrl::fromString($maxLengthUrl);
        self::assertSame($maxLengthUrl, $longUrl->toString());
    }
}
