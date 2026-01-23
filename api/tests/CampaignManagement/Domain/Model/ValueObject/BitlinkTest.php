<?php

declare(strict_types=1);

namespace App\Tests\CampaignManagement\Domain\Model\ValueObject;

use App\CampaignManagement\Domain\Model\ValueObject\Bitlink;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BitlinkTest extends TestCase
{
    #[DataProvider('validBitlinkProvider')]
    public function testFromStringWithValidBitlink(string $value): void
    {
        $bitlink = Bitlink::fromString($value);

        self::assertInstanceOf(Bitlink::class, $bitlink);
        self::assertSame($value, $bitlink->getValue());
    }

    public static function validBitlinkProvider(): array
    {
        return [
            'without protocol' => ['bit.ly/abc123'],
            'with http protocol' => ['http://bit.ly/abc123'],
            'with https protocol' => ['https://bit.ly/abc123'],
            'with www' => ['https://www.bit.ly/abc123'],
            'with hyphens' => ['bit.ly/my-link'],
            'with underscores' => ['bit.ly/my_link'],
            'alphanumeric' => ['bit.ly/aBc123XyZ'],
            'long short code' => ['bit.ly/ThisIsALongShortCode123'],
        ];
    }

    #[DataProvider('invalidBitlinkProvider')]
    public function testFromStringThrowsExceptionForInvalidBitlink(string $value): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid Bitlink format');

        Bitlink::fromString($value);
    }

    public static function invalidBitlinkProvider(): array
    {
        return [
            'empty string' => [''],
            'not bit.ly domain' => ['example.com/abc123'],
            'missing short code' => ['bit.ly/'],
            'invalid characters' => ['bit.ly/abc 123'],
            'invalid domain' => ['bitly.com/abc123'],
            'special characters' => ['bit.ly/abc@123'],
            'spaces' => ['bit.ly/abc 123'],
        ];
    }

    #[DataProvider('shortCodeProvider')]
    public function testFromShortCode(string $shortCode, bool $withProtocol, string $expected): void
    {
        $bitlink = Bitlink::fromShortCode($shortCode, $withProtocol);

        self::assertSame($expected, $bitlink->getValue());
    }

    public static function shortCodeProvider(): array
    {
        return [
            'without protocol' => ['abc123', false, 'bit.ly/abc123'],
            'with protocol' => ['abc123', true, 'https://bit.ly/abc123'],
            'with hyphens' => ['my-link', true, 'https://bit.ly/my-link'],
            'with underscores' => ['my_link', true, 'https://bit.ly/my_link'],
        ];
    }

    public function testFromShortCodeThrowsExceptionForInvalidShortCode(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid short code');

        Bitlink::fromShortCode('invalid code with spaces');
    }

    #[DataProvider('fullUrlProvider')]
    public function testGetFullUrl(string $input, string $expected): void
    {
        $bitlink = Bitlink::fromString($input);

        self::assertSame($expected, $bitlink->getFullUrl());
    }

    public static function fullUrlProvider(): array
    {
        return [
            'without protocol' => ['bit.ly/abc123', 'https://bit.ly/abc123'],
            'with http' => ['http://bit.ly/abc123', 'http://bit.ly/abc123'],
            'with https' => ['https://bit.ly/abc123', 'https://bit.ly/abc123'],
        ];
    }

    #[DataProvider('shortCodeExtractionProvider')]
    public function testGetShortCode(string $input, string $expected): void
    {
        $bitlink = Bitlink::fromString($input);

        self::assertSame($expected, $bitlink->getShortCode());
    }

    public static function shortCodeExtractionProvider(): array
    {
        return [
            'without protocol' => ['bit.ly/abc123', 'abc123'],
            'with https' => ['https://bit.ly/xyz789', 'xyz789'],
            'with hyphens' => ['bit.ly/my-link', 'my-link'],
            'with underscores' => ['bit.ly/my_link', 'my_link'],
        ];
    }

    public function testGetDomain(): void
    {
        $bitlink = Bitlink::fromString('bit.ly/abc123');

        self::assertSame('bit.ly', $bitlink->getDomain());
    }

    public function testEquals(): void
    {
        $bitlink1 = Bitlink::fromString('bit.ly/abc123');
        $bitlink2 = Bitlink::fromString('https://bit.ly/abc123');
        $bitlink3 = Bitlink::fromString('bit.ly/xyz789');

        self::assertTrue($bitlink1->equals($bitlink2)); // Same after normalization
        self::assertFalse($bitlink1->equals($bitlink3));
    }

    #[DataProvider('hasProtocolProvider')]
    public function testHasProtocol(string $input, bool $expected): void
    {
        $bitlink = Bitlink::fromString($input);

        self::assertSame($expected, $bitlink->hasProtocol());
    }

    public static function hasProtocolProvider(): array
    {
        return [
            'without protocol' => ['bit.ly/abc123', false],
            'with http' => ['http://bit.ly/abc123', true],
            'with https' => ['https://bit.ly/abc123', true],
        ];
    }

    public function testWithProtocol(): void
    {
        $bitlink = Bitlink::fromString('bit.ly/abc123');
        $withProtocol = $bitlink->withProtocol();

        self::assertSame('https://bit.ly/abc123', $withProtocol->getValue());
        self::assertNotSame($bitlink, $withProtocol);
    }

    public function testWithProtocolWhenAlreadyHasProtocol(): void
    {
        $bitlink = Bitlink::fromString('https://bit.ly/abc123');
        $withProtocol = $bitlink->withProtocol();

        self::assertSame($bitlink, $withProtocol); // Same instance when already has protocol
    }

    public function testWithoutProtocol(): void
    {
        $bitlink = Bitlink::fromString('https://bit.ly/abc123');
        $withoutProtocol = $bitlink->withoutProtocol();

        self::assertSame('bit.ly/abc123', $withoutProtocol->getValue());
        self::assertNotSame($bitlink, $withoutProtocol);
    }

    public function testToString(): void
    {
        $bitlink = Bitlink::fromString('bit.ly/abc123');

        self::assertSame('bit.ly/abc123', (string) $bitlink);
    }

    public function testJsonSerialize(): void
    {
        $bitlink = Bitlink::fromString('bit.ly/abc123');

        self::assertSame('bit.ly/abc123', $bitlink->jsonSerialize());
        // PHP json_encode escapes slashes by default
        self::assertSame('"bit.ly\/abc123"', json_encode($bitlink));
    }

    #[DataProvider('displayValueProvider')]
    public function testGetDisplayValue(string $input, string $expected): void
    {
        $bitlink = Bitlink::fromString($input);

        self::assertSame($expected, $bitlink->getDisplayValue());
    }

    public static function displayValueProvider(): array
    {
        return [
            'without www' => ['bit.ly/abc123', 'bit.ly/abc123'],
            'with www' => ['https://www.bit.ly/abc123', 'https://bit.ly/abc123'],
        ];
    }

    public function testToHtmlLinkWithDefaults(): void
    {
        $bitlink = Bitlink::fromString('bit.ly/abc123');

        $html = $bitlink->toHtmlLink();

        self::assertSame('<a href="https://bit.ly/abc123">bit.ly/abc123</a>', $html);
    }

    public function testToHtmlLinkWithCustomText(): void
    {
        $bitlink = Bitlink::fromString('bit.ly/abc123');

        $html = $bitlink->toHtmlLink('Click here');

        self::assertSame('<a href="https://bit.ly/abc123">Click here</a>', $html);
    }

    public function testToHtmlLinkWithAttributes(): void
    {
        $bitlink = Bitlink::fromString('bit.ly/abc123');

        $html = $bitlink->toHtmlLink('Click here', ['target' => '_blank', 'rel' => 'noopener']);

        self::assertStringContainsString('target="_blank"', $html);
        self::assertStringContainsString('rel="noopener"', $html);
        self::assertStringContainsString('href="https://bit.ly/abc123"', $html);
    }

    public function testToHtmlLinkEscapesSpecialCharacters(): void
    {
        $bitlink = Bitlink::fromString('bit.ly/abc123');

        $html = $bitlink->toHtmlLink('<script>alert("XSS")</script>');

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testImmutability(): void
    {
        $original = Bitlink::fromString('bit.ly/abc123');
        $withProtocol = $original->withProtocol();

        self::assertSame('bit.ly/abc123', $original->getValue());
        self::assertSame('https://bit.ly/abc123', $withProtocol->getValue());
        self::assertNotSame($original, $withProtocol);
    }
}
