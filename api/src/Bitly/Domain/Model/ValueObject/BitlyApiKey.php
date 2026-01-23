<?php

declare(strict_types=1);

namespace App\Bitly\Domain\Model\ValueObject;

/**
 * Value Object representing a Bitly API key.
 *
 * Validates API key format and provides secure string representation.
 */
final readonly class BitlyApiKey
{
    private const int MIN_LENGTH = 32;

    private function __construct(
        private string $value,
    ) {
    }

    /**
     * Create a BitlyApiKey from a string.
     *
     * @param string $value The API key
     * @return self
     *
     * @throws \InvalidArgumentException If API key is invalid
     */
    public static function fromString(string $value): self
    {
        $value = trim($value);

        if ($value === '') {
            throw new \InvalidArgumentException('Bitly API key cannot be empty');
        }

        if (strlen($value) < self::MIN_LENGTH) {
            throw new \InvalidArgumentException(
                sprintf('Bitly API key is too short. Minimum length: %d characters', self::MIN_LENGTH)
            );
        }

        return new self($value);
    }

    /**
     * Get the raw API key value.
     *
     * ⚠️ Use with caution - exposes sensitive data
     */
    public function toString(): string
    {
        return $this->value;
    }

    /**
     * Get a masked representation for logging/debugging.
     *
     * Example: "a1b2c3d4..." -> "a1b2****"
     */
    public function toMaskedString(): string
    {
        if (strlen($this->value) < 8) {
            return '****';
        }

        return substr($this->value, 0, 4) . '****';
    }

    public function __toString(): string
    {
        return $this->toMaskedString();
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
