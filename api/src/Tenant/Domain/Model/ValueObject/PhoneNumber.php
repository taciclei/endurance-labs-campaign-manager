<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Model\ValueObject;

/**
 * PhoneNumber Value Object.
 *
 * Represents a valid international phone number with E.164 format support.
 * Phone numbers are normalized to E.164 format (+33612345678).
 *
 * @see https://en.wikipedia.org/wiki/E.164
 *
 * @immutable
 */
final readonly class PhoneNumber implements \Stringable, \JsonSerializable
{
    private string $value;
    private string $countryCode;
    private string $nationalNumber;

    /**
     * @throws \InvalidArgumentException if phone number format is invalid
     */
    private function __construct(string $phoneNumber)
    {
        $normalized = $this->normalizePhoneNumber($phoneNumber);

        if (!$this->isValidPhoneNumber($normalized)) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Invalid phone number format: "%s". Expected international format with country code (e.g., +33612345678 or +1-555-123-4567)',
                    $phoneNumber
                )
            );
        }

        $this->value = $normalized;
        [$this->countryCode, $this->nationalNumber] = $this->parsePhoneNumber($normalized);
    }

    /**
     * Create a PhoneNumber from a string.
     *
     * @throws \InvalidArgumentException if phone number format is invalid
     */
    public static function fromString(string $phoneNumber): self
    {
        return new self($phoneNumber);
    }

    /**
     * Create a PhoneNumber from country code and national number.
     *
     * @param string $countryCode Country code with or without + (e.g., "33" or "+33")
     * @param string $nationalNumber National number without leading zero
     * @throws \InvalidArgumentException if format is invalid
     */
    public static function fromParts(string $countryCode, string $nationalNumber): self
    {
        $countryCode = ltrim($countryCode, '+');
        $nationalNumber = ltrim($nationalNumber, '0'); // Remove leading zeros

        return new self('+' . $countryCode . $nationalNumber);
    }

    /**
     * Normalize phone number to E.164 format.
     *
     * Removes spaces, hyphens, parentheses, and dots.
     */
    private function normalizePhoneNumber(string $phoneNumber): string
    {
        // Remove all whitespace and common separators
        $normalized = preg_replace('/[\s\-\(\)\.]+/', '', trim($phoneNumber));

        // Ensure it starts with +
        if (!str_starts_with($normalized, '+')) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Phone number must start with country code (+). Got: "%s"',
                    $phoneNumber
                )
            );
        }

        return $normalized;
    }

    /**
     * Validate phone number format.
     *
     * Basic validation rules:
     * - Must start with +
     * - Must contain only digits after +
     * - Must be between 8 and 15 digits (E.164 standard)
     */
    private function isValidPhoneNumber(string $phoneNumber): bool
    {
        // Must start with +
        if (!str_starts_with($phoneNumber, '+')) {
            return false;
        }

        // Remove + to get digits only
        $digits = substr($phoneNumber, 1);

        // Must contain only digits
        if (!ctype_digit($digits)) {
            return false;
        }

        // E.164: minimum 1 digit country code + 7 digits number = 8 total
        // E.164: maximum 3 digit country code + 12 digits number = 15 total
        $length = strlen($digits);
        if ($length < 8 || $length > 15) {
            return false;
        }

        return true;
    }

    /**
     * Parse phone number into country code and national number.
     *
     * @return array{0: string, 1: string} [countryCode, nationalNumber]
     */
    private function parsePhoneNumber(string $phoneNumber): array
    {
        $digits = substr($phoneNumber, 1); // Remove +

        // Common country codes (1-3 digits)
        $knownCountryCodes = [
            // 1 digit
            '1' => ['length' => 1, 'countries' => ['US', 'CA']],
            '7' => ['length' => 1, 'countries' => ['RU', 'KZ']],

            // 2 digits
            '20' => ['length' => 2, 'countries' => ['EG']],
            '27' => ['length' => 2, 'countries' => ['ZA']],
            '30' => ['length' => 2, 'countries' => ['GR']],
            '31' => ['length' => 2, 'countries' => ['NL']],
            '32' => ['length' => 2, 'countries' => ['BE']],
            '33' => ['length' => 2, 'countries' => ['FR']],
            '34' => ['length' => 2, 'countries' => ['ES']],
            '39' => ['length' => 2, 'countries' => ['IT']],
            '41' => ['length' => 2, 'countries' => ['CH']],
            '44' => ['length' => 2, 'countries' => ['UK']],
            '45' => ['length' => 2, 'countries' => ['DK']],
            '46' => ['length' => 2, 'countries' => ['SE']],
            '47' => ['length' => 2, 'countries' => ['NO']],
            '48' => ['length' => 2, 'countries' => ['PL']],
            '49' => ['length' => 2, 'countries' => ['DE']],
            '51' => ['length' => 2, 'countries' => ['PE']],
            '52' => ['length' => 2, 'countries' => ['MX']],
            '55' => ['length' => 2, 'countries' => ['BR']],
            '61' => ['length' => 2, 'countries' => ['AU']],
            '81' => ['length' => 2, 'countries' => ['JP']],
            '82' => ['length' => 2, 'countries' => ['KR']],
            '86' => ['length' => 2, 'countries' => ['CN']],
            '90' => ['length' => 2, 'countries' => ['TR']],
            '91' => ['length' => 2, 'countries' => ['IN']],

            // 3 digits
            '351' => ['length' => 3, 'countries' => ['PT']],
            '352' => ['length' => 3, 'countries' => ['LU']],
            '353' => ['length' => 3, 'countries' => ['IE']],
            '358' => ['length' => 3, 'countries' => ['FI']],
        ];

        // Try to match known country codes
        foreach ([3, 2, 1] as $length) {
            $potentialCode = substr($digits, 0, $length);
            if (isset($knownCountryCodes[$potentialCode])) {
                return [$potentialCode, substr($digits, $length)];
            }
        }

        // Fallback: assume 1-3 digit country code based on total length
        if (strlen($digits) >= 11) {
            // Likely 3-digit country code
            return [substr($digits, 0, 3), substr($digits, 3)];
        } elseif (strlen($digits) >= 10) {
            // Likely 2-digit country code
            return [substr($digits, 0, 2), substr($digits, 2)];
        } else {
            // Likely 1-digit country code
            return [substr($digits, 0, 1), substr($digits, 1)];
        }
    }

    /**
     * Get the full E.164 formatted phone number.
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Get the country code (without +).
     */
    public function getCountryCode(): string
    {
        return $this->countryCode;
    }

    /**
     * Get the national number (without country code).
     */
    public function getNationalNumber(): string
    {
        return $this->nationalNumber;
    }

    /**
     * Get formatted phone number with spaces for readability.
     *
     * Example: +33 6 12 34 56 78
     */
    public function getFormatted(): string
    {
        $national = $this->nationalNumber;

        // Format based on country code
        return match ($this->countryCode) {
            // France: +33 6 12 34 56 78
            '33' => '+' . $this->countryCode . ' ' . $this->formatInGroups($national, [1, 2, 2, 2, 2]),

            // US/Canada: +1 555-123-4567
            '1' => '+' . $this->countryCode . ' ' . $this->formatInGroups($national, [3, 3, 4], '-'),

            // UK: +44 20 1234 5678
            '44' => '+' . $this->countryCode . ' ' . $this->formatInGroups($national, [2, 4, 4]),

            // Default: +XX XXX XXX XXX
            default => '+' . $this->countryCode . ' ' . $this->formatInGroups($national, [3, 3, 3]),
        };
    }

    /**
     * Format number in groups with separator.
     *
     * @param array<int> $groups Array of group sizes
     */
    private function formatInGroups(string $number, array $groups, string $separator = ' '): string
    {
        $result = [];
        $offset = 0;

        foreach ($groups as $groupSize) {
            if ($offset >= strlen($number)) {
                break;
            }

            $result[] = substr($number, $offset, $groupSize);
            $offset += $groupSize;
        }

        // Add remaining digits
        if ($offset < strlen($number)) {
            $result[] = substr($number, $offset);
        }

        return implode($separator, array_filter($result));
    }

    /**
     * Get international format (same as getFormatted but more semantic).
     */
    public function getInternationalFormat(): string
    {
        return $this->getFormatted();
    }

    /**
     * Get national format (without country code, with leading zero if applicable).
     *
     * Example: For +33612345678 → 06 12 34 56 78
     */
    public function getNationalFormat(): string
    {
        $national = $this->nationalNumber;

        // Add leading zero for countries that use it
        $withLeadingZero = match ($this->countryCode) {
            '33', '44', '39', '34', '49' => '0' . $national, // France, UK, Italy, Spain, Germany
            default => $national,
        };

        return $this->formatInGroups($withLeadingZero, [2, 2, 2, 2, 2]);
    }

    /**
     * Get clickable tel: link.
     */
    public function getTelLink(): string
    {
        return 'tel:' . $this->value;
    }

    /**
     * Create a clickable HTML link.
     *
     * @param string|null $text Link text (defaults to formatted phone number)
     * @param array<string, string> $attributes Additional HTML attributes
     */
    public function toHtmlLink(?string $text = null, array $attributes = []): string
    {
        $linkText = $text ?? $this->getFormatted();

        $attrs = '';
        foreach ($attributes as $key => $value) {
            $attrs .= sprintf(' %s="%s"', htmlspecialchars($key), htmlspecialchars($value));
        }

        return sprintf(
            '<a href="%s"%s>%s</a>',
            htmlspecialchars($this->getTelLink()),
            $attrs,
            htmlspecialchars($linkText)
        );
    }

    /**
     * Check if this phone number equals another.
     */
    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * Check if this phone number is from a specific country code.
     */
    public function hasCountryCode(string $countryCode): bool
    {
        return $this->countryCode === ltrim($countryCode, '+');
    }

    /**
     * Check if this is a French phone number.
     */
    public function isFrench(): bool
    {
        return $this->countryCode === '33';
    }

    /**
     * Check if this is a mobile number (basic heuristic based on country).
     */
    public function isMobile(): bool
    {
        $firstDigit = substr($this->nationalNumber, 0, 1);

        return match ($this->countryCode) {
            '33' => in_array($firstDigit, ['6', '7'], true), // France mobile: 06 or 07
            '44' => $firstDigit === '7', // UK mobile: 07
            '1' => in_array(substr($this->nationalNumber, 0, 3), ['201', '202', '301', '302'], true), // US/CA (simplified)
            default => false, // Unknown
        };
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function jsonSerialize(): string
    {
        return $this->value;
    }
}
