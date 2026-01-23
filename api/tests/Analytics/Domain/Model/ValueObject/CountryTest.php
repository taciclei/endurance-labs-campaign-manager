<?php

declare(strict_types=1);

namespace App\Tests\Analytics\Domain\Model\ValueObject;

use App\Analytics\Domain\Model\ValueObject\Country;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Webmozart\Assert\InvalidArgumentException;

final class CountryTest extends TestCase
{
    public function testFromStringCreatesValidCountry(): void
    {
        $country = Country::fromString('FR');

        self::assertInstanceOf(Country::class, $country);
        self::assertSame('FR', $country->toString());
    }

    public function testFromStringNormalizesLowercaseCode(): void
    {
        $country = Country::fromString('fr');

        self::assertSame('FR', $country->toString());
    }

    public function testFromStringNormalizesCodeWithWhitespace(): void
    {
        $country = Country::fromString('  us  ');

        self::assertSame('US', $country->toString());
    }

    public function testFromStringThrowsExceptionForEmptyCode(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Country code cannot be empty');

        Country::fromString('');
    }

    public function testFromStringThrowsExceptionForInvalidLength(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Country code must be exactly 2 characters');

        Country::fromString('USA');
    }

    public function testFromStringThrowsExceptionForSingleCharacter(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Country code must be exactly 2 characters');

        Country::fromString('F');
    }

    public function testFromStringThrowsExceptionForNonAlphabeticCharacters(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Country code must contain only uppercase letters');

        Country::fromString('F1');
    }

    public function testGetNameReturnsCountryNameForKnownCode(): void
    {
        $france = Country::fromString('FR');
        $usa = Country::fromString('US');
        $germany = Country::fromString('DE');

        self::assertSame('France', $france->getName());
        self::assertSame('United States', $usa->getName());
        self::assertSame('Germany', $germany->getName());
    }

    public function testGetNameReturnsCodeForUnknownCountry(): void
    {
        $unknown = Country::fromString('ZZ');

        self::assertSame('ZZ', $unknown->getName());
    }

    public function testEqualsReturnsTrueForSameCountry(): void
    {
        $france1 = Country::fromString('FR');
        $france2 = Country::fromString('fr');

        self::assertTrue($france1->equals($france2));
    }

    public function testEqualsReturnsFalseForDifferentCountries(): void
    {
        $france = Country::fromString('FR');
        $germany = Country::fromString('DE');

        self::assertFalse($france->equals($germany));
    }

    #[DataProvider('validCountryCodesProvider')]
    public function testValidCountryCodes(string $code, string $expectedNormalized): void
    {
        $country = Country::fromString($code);

        self::assertSame($expectedNormalized, $country->toString());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function validCountryCodesProvider(): iterable
    {
        yield 'France uppercase' => ['FR', 'FR'];
        yield 'France lowercase' => ['fr', 'FR'];
        yield 'United States' => ['US', 'US'];
        yield 'Germany' => ['DE', 'DE'];
        yield 'Canada' => ['CA', 'CA'];
        yield 'Japan' => ['JP', 'JP'];
        yield 'With whitespace' => ['  GB  ', 'GB'];
    }

    #[DataProvider('invalidCountryCodesProvider')]
    public function testInvalidCountryCodesThrowException(string $invalidCode): void
    {
        $this->expectException(InvalidArgumentException::class);

        Country::fromString($invalidCode);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidCountryCodesProvider(): iterable
    {
        yield 'Empty string' => [''];
        yield 'Too long' => ['USA'];
        yield 'Too short' => ['F'];
        yield 'Numbers' => ['12'];
        yield 'Mixed alphanumeric' => ['F1'];
        yield 'Special characters' => ['F@'];
        yield 'Whitespace only' => ['  '];
    }

    public function testCountryIsImmutable(): void
    {
        $country = Country::fromString('FR');

        // Country is readonly, so we can't modify it
        // This test just ensures the class is marked as readonly
        $reflection = new \ReflectionClass(Country::class);

        self::assertTrue($reflection->isReadOnly(), 'Country should be a readonly class');
    }
}
