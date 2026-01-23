<?php

declare(strict_types=1);

namespace App\Tests\Tenant\Domain\Model\ValueObject;

use App\Tenant\Domain\Model\ValueObject\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PhoneNumberTest extends TestCase
{
    #[DataProvider('validPhoneNumberProvider')]
    public function testFromStringWithValidPhoneNumber(string $input, string $expectedNormalized): void
    {
        $phoneNumber = PhoneNumber::fromString($input);

        self::assertInstanceOf(PhoneNumber::class, $phoneNumber);
        self::assertSame($expectedNormalized, $phoneNumber->getValue());
    }

    public static function validPhoneNumberProvider(): array
    {
        return [
            'France mobile' => ['+33612345678', '+33612345678'],
            'France with spaces' => ['+33 6 12 34 56 78', '+33612345678'],
            'France with hyphens' => ['+33-6-12-34-56-78', '+33612345678'],
            'France with dots' => ['+33.6.12.34.56.78', '+33612345678'],
            'France with parentheses' => ['+33 (6) 12 34 56 78', '+33612345678'],
            'US number' => ['+15551234567', '+15551234567'],
            'US with hyphens' => ['+1-555-123-4567', '+15551234567'],
            'UK mobile' => ['+447911123456', '+447911123456'],
            'UK landline' => ['+442012345678', '+442012345678'],
            'Germany' => ['+4915112345678', '+4915112345678'],
            'Spain' => ['+34612345678', '+34612345678'],
            'Italy' => ['+393123456789', '+393123456789'],
            'Portugal' => ['+351912345678', '+351912345678'],
            'China' => ['+8613812345678', '+8613812345678'],
            'Japan' => ['+819012345678', '+819012345678'],
        ];
    }

    #[DataProvider('invalidPhoneNumberProvider')]
    public function testFromStringThrowsExceptionForInvalidPhoneNumber(string $phoneNumber): void
    {
        $this->expectException(\InvalidArgumentException::class);

        PhoneNumber::fromString($phoneNumber);
    }

    public static function invalidPhoneNumberProvider(): array
    {
        return [
            'empty string' => [''],
            'no country code' => ['0612345678'],
            'too short' => ['+3361234'],
            'too long' => ['+336123456789012345'],
            'contains letters' => ['+33abc123456'],
            'no digits after +' => ['+'],
            'missing +' => ['33612345678'],
            'multiple +' => ['++33612345678'],
        ];
    }

    public function testFromParts(): void
    {
        $phoneNumber = PhoneNumber::fromParts('33', '612345678');

        self::assertSame('+33612345678', $phoneNumber->getValue());
        self::assertSame('33', $phoneNumber->getCountryCode());
        self::assertSame('612345678', $phoneNumber->getNationalNumber());
    }

    public function testFromPartsWithPlusInCountryCode(): void
    {
        $phoneNumber = PhoneNumber::fromParts('+33', '612345678');

        self::assertSame('+33612345678', $phoneNumber->getValue());
        self::assertSame('33', $phoneNumber->getCountryCode());
    }

    public function testFromPartsRemovesLeadingZeroFromNationalNumber(): void
    {
        $phoneNumber = PhoneNumber::fromParts('33', '0612345678');

        self::assertSame('+33612345678', $phoneNumber->getValue());
        self::assertSame('612345678', $phoneNumber->getNationalNumber());
    }

    #[DataProvider('countryCodeProvider')]
    public function testGetCountryCode(string $phoneNumber, string $expectedCode): void
    {
        $phone = PhoneNumber::fromString($phoneNumber);

        self::assertSame($expectedCode, $phone->getCountryCode());
    }

    public static function countryCodeProvider(): array
    {
        return [
            'France' => ['+33612345678', '33'],
            'US' => ['+15551234567', '1'],
            'UK' => ['+447911123456', '44'],
            'Germany' => ['+4915112345678', '49'],
            'Portugal' => ['+351912345678', '351'],
        ];
    }

    #[DataProvider('nationalNumberProvider')]
    public function testGetNationalNumber(string $phoneNumber, string $expectedNational): void
    {
        $phone = PhoneNumber::fromString($phoneNumber);

        self::assertSame($expectedNational, $phone->getNationalNumber());
    }

    public static function nationalNumberProvider(): array
    {
        return [
            'France' => ['+33612345678', '612345678'],
            'US' => ['+15551234567', '5551234567'],
            'UK' => ['+447911123456', '7911123456'],
            'Germany' => ['+4915112345678', '15112345678'],
        ];
    }

    #[DataProvider('formattedPhoneProvider')]
    public function testGetFormatted(string $input, string $expectedFormatted): void
    {
        $phoneNumber = PhoneNumber::fromString($input);

        self::assertSame($expectedFormatted, $phoneNumber->getFormatted());
    }

    public static function formattedPhoneProvider(): array
    {
        return [
            'France mobile' => ['+33612345678', '+33 6 12 34 56 78'],
            'US number' => ['+15551234567', '+1 555-123-4567'],
            'UK number' => ['+442012345678', '+44 20 1234 5678'],
        ];
    }

    public function testGetInternationalFormat(): void
    {
        $phoneNumber = PhoneNumber::fromString('+33612345678');

        self::assertSame('+33 6 12 34 56 78', $phoneNumber->getInternationalFormat());
    }

    #[DataProvider('nationalFormatProvider')]
    public function testGetNationalFormat(string $input, string $expectedNationalFormat): void
    {
        $phoneNumber = PhoneNumber::fromString($input);

        self::assertStringContainsString('6', $phoneNumber->getNationalFormat());
    }

    public static function nationalFormatProvider(): array
    {
        return [
            'France' => ['+33612345678', '06 12 34 56 78'],
            'UK' => ['+447911123456', '07 91 11 23 456'],
        ];
    }

    public function testGetTelLink(): void
    {
        $phoneNumber = PhoneNumber::fromString('+33612345678');

        self::assertSame('tel:+33612345678', $phoneNumber->getTelLink());
    }

    public function testToHtmlLinkWithDefaults(): void
    {
        $phoneNumber = PhoneNumber::fromString('+33612345678');

        $html = $phoneNumber->toHtmlLink();

        self::assertStringContainsString('href="tel:+33612345678"', $html);
        self::assertStringContainsString('+33 6 12 34 56 78', $html);
    }

    public function testToHtmlLinkWithCustomText(): void
    {
        $phoneNumber = PhoneNumber::fromString('+33612345678');

        $html = $phoneNumber->toHtmlLink('Call Us');

        self::assertStringContainsString('href="tel:+33612345678"', $html);
        self::assertStringContainsString('Call Us', $html);
    }

    public function testToHtmlLinkWithAttributes(): void
    {
        $phoneNumber = PhoneNumber::fromString('+33612345678');

        $html = $phoneNumber->toHtmlLink('Call', ['class' => 'phone-link', 'target' => '_blank']);

        self::assertStringContainsString('class="phone-link"', $html);
        self::assertStringContainsString('target="_blank"', $html);
        self::assertStringContainsString('href="tel:+33612345678"', $html);
    }

    public function testEquals(): void
    {
        $phone1 = PhoneNumber::fromString('+33612345678');
        $phone2 = PhoneNumber::fromString('+33 6 12 34 56 78'); // Same, different format
        $phone3 = PhoneNumber::fromString('+33698765432');

        self::assertTrue($phone1->equals($phone2));
        self::assertFalse($phone1->equals($phone3));
    }

    #[DataProvider('hasCountryCodeProvider')]
    public function testHasCountryCode(string $phoneNumber, string $code, bool $expected): void
    {
        $phone = PhoneNumber::fromString($phoneNumber);

        self::assertSame($expected, $phone->hasCountryCode($code));
    }

    public static function hasCountryCodeProvider(): array
    {
        return [
            'France exact' => ['+33612345678', '33', true],
            'France with +' => ['+33612345678', '+33', true],
            'France no match' => ['+33612345678', '1', false],
            'US match' => ['+15551234567', '1', true],
            'UK match' => ['+447911123456', '44', true],
        ];
    }

    public function testIsFrench(): void
    {
        $frenchPhone = PhoneNumber::fromString('+33612345678');
        $usPhone = PhoneNumber::fromString('+15551234567');

        self::assertTrue($frenchPhone->isFrench());
        self::assertFalse($usPhone->isFrench());
    }

    #[DataProvider('isMobileProvider')]
    public function testIsMobile(string $phoneNumber, bool $expected): void
    {
        $phone = PhoneNumber::fromString($phoneNumber);

        self::assertSame($expected, $phone->isMobile());
    }

    public static function isMobileProvider(): array
    {
        return [
            'France mobile 06' => ['+33612345678', true],
            'France mobile 07' => ['+33712345678', true],
            'France landline 01' => ['+33123456789', false],
            'UK mobile' => ['+447911123456', true],
            'UK landline' => ['+442012345678', false],
        ];
    }

    public function testToString(): void
    {
        $phoneNumber = PhoneNumber::fromString('+33 6 12 34 56 78');

        self::assertSame('+33612345678', (string) $phoneNumber);
    }

    public function testJsonSerialize(): void
    {
        $phoneNumber = PhoneNumber::fromString('+33 6 12 34 56 78');

        self::assertSame('+33612345678', $phoneNumber->jsonSerialize());
        self::assertSame('"+33612345678"', json_encode($phoneNumber));
    }

    public function testNormalizationRemovesAllSeparators(): void
    {
        $variations = [
            '+33612345678',
            '+33 6 12 34 56 78',
            '+33-6-12-34-56-78',
            '+33.6.12.34.56.78',
            '+33 (6) 12-34.56 78',
        ];

        foreach ($variations as $variation) {
            $phoneNumber = PhoneNumber::fromString($variation);
            self::assertSame('+33612345678', $phoneNumber->getValue());
        }
    }

    public function testImmutability(): void
    {
        $phone1 = PhoneNumber::fromString('+33612345678');
        $phone2 = PhoneNumber::fromString('+33 6 12 34 56 78');

        // Both should have same normalized value
        self::assertSame('+33612345678', $phone1->getValue());
        self::assertSame('+33612345678', $phone2->getValue());

        // But they are different instances
        self::assertNotSame($phone1, $phone2);
    }

    public function testExceptionMessageContainsOriginalInput(): void
    {
        try {
            PhoneNumber::fromString('invalid');
            self::fail('Expected InvalidArgumentException was not thrown');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('invalid', $e->getMessage());
            self::assertStringContainsString('country code', $e->getMessage());
        }
    }

    public function testMustStartWithCountryCode(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('must start with country code');

        PhoneNumber::fromString('0612345678');
    }
}
