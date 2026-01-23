<?php

declare(strict_types=1);

namespace App\Tests\Tenant\Domain\Model\ValueObject;

use App\Tenant\Domain\Model\ValueObject\EmailAddress;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailAddressTest extends TestCase
{
    #[DataProvider('validEmailProvider')]
    public function testFromStringWithValidEmail(string $email, string $expectedNormalized): void
    {
        $emailAddress = EmailAddress::fromString($email);

        self::assertInstanceOf(EmailAddress::class, $emailAddress);
        self::assertSame($expectedNormalized, $emailAddress->getValue());
    }

    public static function validEmailProvider(): array
    {
        return [
            'lowercase' => ['test@example.com', 'test@example.com'],
            'uppercase' => ['TEST@EXAMPLE.COM', 'test@example.com'],
            'mixed case' => ['Test@Example.Com', 'test@example.com'],
            'with plus' => ['user+tag@example.com', 'user+tag@example.com'],
            'with dot' => ['first.last@example.com', 'first.last@example.com'],
            'with underscore' => ['user_name@example.com', 'user_name@example.com'],
            'with hyphen in domain' => ['user@my-domain.com', 'user@my-domain.com'],
            'subdomain' => ['user@mail.example.com', 'user@mail.example.com'],
            'with numbers' => ['user123@example456.com', 'user123@example456.com'],
            'with whitespace trimmed' => ['  test@example.com  ', 'test@example.com'],
        ];
    }

    #[DataProvider('invalidEmailProvider')]
    public function testFromStringThrowsExceptionForInvalidEmail(string $email): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid email address format');

        EmailAddress::fromString($email);
    }

    public static function invalidEmailProvider(): array
    {
        return [
            'empty string' => [''],
            'no @ symbol' => ['testexample.com'],
            'multiple @ symbols' => ['test@@example.com'],
            'no domain' => ['test@'],
            'no local part' => ['@example.com'],
            'no TLD' => ['test@example'],
            'spaces in email' => ['test @example.com'],
            'spaces in domain' => ['test@exam ple.com'],
            'double dots' => ['test..user@example.com'],
            'starts with dot' => ['.test@example.com'],
            'ends with dot' => ['test.@example.com'],
        ];
    }

    public function testGetValue(): void
    {
        $email = EmailAddress::fromString('Test@Example.COM');

        self::assertSame('test@example.com', $email->getValue());
    }

    #[DataProvider('localPartProvider')]
    public function testGetLocalPart(string $input, string $expectedLocal): void
    {
        $email = EmailAddress::fromString($input);

        self::assertSame($expectedLocal, $email->getLocalPart());
    }

    public static function localPartProvider(): array
    {
        return [
            'simple' => ['user@example.com', 'user'],
            'with plus' => ['user+tag@example.com', 'user+tag'],
            'with dot' => ['first.last@example.com', 'first.last'],
            'normalized' => ['USER@example.com', 'user'],
        ];
    }

    #[DataProvider('domainProvider')]
    public function testGetDomain(string $input, string $expectedDomain): void
    {
        $email = EmailAddress::fromString($input);

        self::assertSame($expectedDomain, $email->getDomain());
    }

    public static function domainProvider(): array
    {
        return [
            'simple' => ['user@example.com', 'example.com'],
            'subdomain' => ['user@mail.example.com', 'mail.example.com'],
            'hyphenated' => ['user@my-company.com', 'my-company.com'],
            'normalized' => ['user@EXAMPLE.COM', 'example.com'],
        ];
    }

    #[DataProvider('hasDomainProvider')]
    public function testHasDomain(string $email, string $domain, bool $expected): void
    {
        $emailAddress = EmailAddress::fromString($email);

        self::assertSame($expected, $emailAddress->hasDomain($domain));
    }

    public static function hasDomainProvider(): array
    {
        return [
            'exact match' => ['user@example.com', 'example.com', true],
            'case insensitive' => ['user@EXAMPLE.COM', 'example.com', true],
            'no match' => ['user@example.com', 'other.com', false],
            'subdomain no match' => ['user@mail.example.com', 'example.com', false],
        ];
    }

    public function testEquals(): void
    {
        $email1 = EmailAddress::fromString('test@example.com');
        $email2 = EmailAddress::fromString('TEST@EXAMPLE.COM');
        $email3 = EmailAddress::fromString('other@example.com');

        self::assertTrue($email1->equals($email2)); // Case insensitive
        self::assertFalse($email1->equals($email3));
    }

    #[DataProvider('disposableEmailProvider')]
    public function testIsDisposable(string $email, bool $expected): void
    {
        $emailAddress = EmailAddress::fromString($email);

        self::assertSame($expected, $emailAddress->isDisposable());
    }

    public static function disposableEmailProvider(): array
    {
        return [
            'tempmail' => ['user@tempmail.com', true],
            'throwaway' => ['user@throwaway.email', true],
            'guerrilla' => ['user@guerrillamail.com', true],
            'mailinator' => ['user@mailinator.com', true],
            '10minutemail' => ['user@10minutemail.com', true],
            'legitimate domain' => ['user@example.com', false],
            'gmail' => ['user@gmail.com', false],
        ];
    }

    #[DataProvider('freeProviderEmailProvider')]
    public function testIsFreeProvider(string $email, bool $expected): void
    {
        $emailAddress = EmailAddress::fromString($email);

        self::assertSame($expected, $emailAddress->isFreeProvider());
    }

    public static function freeProviderEmailProvider(): array
    {
        return [
            'gmail' => ['user@gmail.com', true],
            'yahoo' => ['user@yahoo.com', true],
            'hotmail' => ['user@hotmail.com', true],
            'outlook' => ['user@outlook.com', true],
            'icloud' => ['user@icloud.com', true],
            'protonmail' => ['user@protonmail.com', true],
            'corporate domain' => ['user@company.com', false],
            'custom domain' => ['user@example.com', false],
        ];
    }

    #[DataProvider('obfuscatedEmailProvider')]
    public function testGetObfuscated(string $email, string $expected): void
    {
        $emailAddress = EmailAddress::fromString($email);

        self::assertSame($expected, $emailAddress->getObfuscated());
    }

    public static function obfuscatedEmailProvider(): array
    {
        return [
            'normal email' => ['john.doe@example.com', 'j***e@example.com'],
            'short local' => ['ab@example.com', 'a***b@example.com'],
            'very short' => ['a@example.com', 'a***@example.com'],
            'long email' => ['verylongemailaddress@example.com', 'v***s@example.com'],
        ];
    }

    #[DataProvider('mailtoLinkProvider')]
    public function testToMailtoLink(string $email, ?string $subject, ?string $body, string $expected): void
    {
        $emailAddress = EmailAddress::fromString($email);

        self::assertSame($expected, $emailAddress->toMailtoLink($subject, $body));
    }

    public static function mailtoLinkProvider(): array
    {
        return [
            'no params' => [
                'test@example.com',
                null,
                null,
                'mailto:test@example.com'
            ],
            'with subject' => [
                'test@example.com',
                'Hello World',
                null,
                'mailto:test@example.com?subject=Hello+World'
            ],
            'with body' => [
                'test@example.com',
                null,
                'This is a test',
                'mailto:test@example.com?body=This+is+a+test'
            ],
            'with both' => [
                'test@example.com',
                'Hello',
                'Test message',
                'mailto:test@example.com?subject=Hello&body=Test+message'
            ],
            'with special chars' => [
                'test@example.com',
                'Question?',
                'Line 1
Line 2',
                'mailto:test@example.com?subject=Question%3F&body=Line+1%0ALine+2'
            ],
        ];
    }

    public function testToHtmlLinkWithDefaults(): void
    {
        $email = EmailAddress::fromString('test@example.com');

        $html = $email->toHtmlLink();

        self::assertSame('<a href="mailto:test@example.com">test@example.com</a>', $html);
    }

    public function testToHtmlLinkWithCustomText(): void
    {
        $email = EmailAddress::fromString('test@example.com');

        $html = $email->toHtmlLink('Contact Us');

        self::assertSame('<a href="mailto:test@example.com">Contact Us</a>', $html);
    }

    public function testToHtmlLinkWithAttributes(): void
    {
        $email = EmailAddress::fromString('test@example.com');

        $html = $email->toHtmlLink('Email', ['class' => 'email-link', 'target' => '_blank']);

        self::assertStringContainsString('class="email-link"', $html);
        self::assertStringContainsString('target="_blank"', $html);
        self::assertStringContainsString('href="mailto:test@example.com"', $html);
    }

    public function testToHtmlLinkEscapesSpecialCharacters(): void
    {
        $email = EmailAddress::fromString('test@example.com');

        $html = $email->toHtmlLink('<script>alert("XSS")</script>');

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testToString(): void
    {
        $email = EmailAddress::fromString('Test@Example.COM');

        self::assertSame('test@example.com', (string) $email);
    }

    public function testJsonSerialize(): void
    {
        $email = EmailAddress::fromString('Test@Example.COM');

        self::assertSame('test@example.com', $email->jsonSerialize());
        self::assertSame('"test@example.com"', json_encode($email));
    }

    public function testImmutability(): void
    {
        $email1 = EmailAddress::fromString('test@example.com');
        $email2 = EmailAddress::fromString('TEST@EXAMPLE.COM');

        // Both should have same normalized value
        self::assertSame('test@example.com', $email1->getValue());
        self::assertSame('test@example.com', $email2->getValue());

        // But they are different instances
        self::assertNotSame($email1, $email2);
    }

    public function testCaseInsensitiveNormalization(): void
    {
        $variations = [
            'test@example.com',
            'TEST@EXAMPLE.COM',
            'Test@Example.Com',
            'TeSt@ExAmPlE.cOm',
        ];

        $normalized = [];
        foreach ($variations as $variation) {
            $email = EmailAddress::fromString($variation);
            $normalized[] = $email->getValue();
        }

        // All should be normalized to the same value
        self::assertCount(4, $normalized);
        self::assertSame('test@example.com', $normalized[0]);
        self::assertSame('test@example.com', $normalized[1]);
        self::assertSame('test@example.com', $normalized[2]);
        self::assertSame('test@example.com', $normalized[3]);
    }
}
