<?php

declare(strict_types=1);

namespace App\Bitly\Domain\Model\ValueObject;

/**
 * Value Object representing a long URL to be shortened.
 *
 * Validates that URL:
 * - Is not empty
 * - Starts with http:// or https://
 * - Has valid URL format
 * - Is not too long (max 2048 characters)
 */
final readonly class LongUrl
{
    private const int MAX_LENGTH = 2048;

    private function __construct(
        private string $value,
    ) {
    }

    /**
     * Create a LongUrl from a string.
     *
     * @param string $value The URL string
     * @return self
     *
     * @throws \InvalidArgumentException If URL is invalid
     */
    public static function fromString(string $value): self
    {
        $value = trim($value);

        if ($value === '') {
            throw new \InvalidArgumentException('URL cannot be empty');
        }

        if (strlen($value) > self::MAX_LENGTH) {
            throw new \InvalidArgumentException(
                sprintf('URL is too long. Maximum length: %d characters', self::MAX_LENGTH)
            );
        }

        if (!str_starts_with($value, 'http://') && !str_starts_with($value, 'https://')) {
            throw new \InvalidArgumentException(
                'URL must start with http:// or https://'
            );
        }

        if (!filter_var($value, FILTER_VALIDATE_URL)) {
            throw new \InvalidArgumentException(
                sprintf('Invalid URL format: "%s"', $value)
            );
        }

        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->toString();
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * Get the domain from the URL.
     *
     * Example: "https://example.com/path" -> "example.com"
     */
    public function getDomain(): string
    {
        $parsedUrl = parse_url($this->value);

        return $parsedUrl['host'] ?? '';
    }

    /**
     * Check if URL uses HTTPS.
     */
    public function isSecure(): bool
    {
        return str_starts_with($this->value, 'https://');
    }
}
