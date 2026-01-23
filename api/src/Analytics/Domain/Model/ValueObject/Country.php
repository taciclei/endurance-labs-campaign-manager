<?php

declare(strict_types=1);

namespace App\Analytics\Domain\Model\ValueObject;

use Webmozart\Assert\Assert;

/**
 * Country Value Object.
 *
 * Represents an ISO 3166-1 alpha-2 country code (e.g., "FR", "US", "GB").
 * Immutable value object ensuring data integrity.
 *
 * @see https://en.wikipedia.org/wiki/ISO_3166-1_alpha-2
 */
final readonly class Country
{
    /**
     * Common country codes for validation.
     *
     * @var array<string>
     */
    private const array VALID_CODES = [
        'FR', 'US', 'GB', 'DE', 'ES', 'IT', 'PT', 'BE', 'NL', 'CH',
        'CA', 'AU', 'JP', 'CN', 'IN', 'BR', 'MX', 'AR', 'RU', 'ZA',
        'SE', 'NO', 'DK', 'FI', 'PL', 'CZ', 'AT', 'IE', 'GR', 'RO',
        'HU', 'BG', 'HR', 'SK', 'SI', 'LT', 'LV', 'EE', 'LU', 'MT',
        'CY', 'IS', 'LI', 'MC', 'SM', 'VA', 'AD', 'AL', 'BA', 'BY',
        'MD', 'MK', 'ME', 'RS', 'UA', 'TR', 'IL', 'SA', 'AE', 'KW',
        'QA', 'OM', 'BH', 'JO', 'LB', 'EG', 'MA', 'TN', 'DZ', 'LY',
        'SG', 'MY', 'TH', 'VN', 'ID', 'PH', 'KR', 'TW', 'HK', 'NZ',
    ];

    private function __construct(private string $code)
    {
        Assert::notEmpty($code, 'Country code cannot be empty');
        Assert::length($code, 2, 'Country code must be exactly 2 characters (ISO 3166-1 alpha-2)');
        Assert::regex($code, '/^[A-Z]{2}$/', 'Country code must contain only uppercase letters');

        // Optional: strict validation against known codes
        // Assert::inArray($code, self::VALID_CODES, sprintf('Invalid country code "%s"', $code));
    }

    public static function fromString(string $code): self
    {
        $normalizedCode = strtoupper(trim($code));

        return new self($normalizedCode);
    }

    public function toString(): string
    {
        return $this->code;
    }

    public function __toString(): string
    {
        return $this->code;
    }

    public function equals(self $other): bool
    {
        return $this->code === $other->code;
    }

    /**
     * Get human-readable country name (basic implementation).
     *
     * For production, use a dedicated library like intl extension or symfony/intl.
     */
    public function getName(): string
    {
        $names = [
            'FR' => 'France',
            'US' => 'United States',
            'GB' => 'United Kingdom',
            'DE' => 'Germany',
            'ES' => 'Spain',
            'IT' => 'Italy',
            'PT' => 'Portugal',
            'BE' => 'Belgium',
            'NL' => 'Netherlands',
            'CH' => 'Switzerland',
            'CA' => 'Canada',
            'AU' => 'Australia',
            'JP' => 'Japan',
            'CN' => 'China',
            'IN' => 'India',
            'BR' => 'Brazil',
            'MX' => 'Mexico',
        ];

        return $names[$this->code] ?? $this->code;
    }
}
