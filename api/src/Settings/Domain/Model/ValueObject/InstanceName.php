<?php

declare(strict_types=1);

namespace App\Settings\Domain\Model\ValueObject;

/**
 * Value Object representing the instance name.
 *
 * Validates and encapsulates the platform instance name (e.g., "Endurance Labs Campaign Manager").
 */
final readonly class InstanceName
{
    private const int MIN_LENGTH = 1;
    private const int MAX_LENGTH = 255;

    private function __construct(private string $value)
    {
    }

    /**
     * Create InstanceName from string.
     *
     * @throws \InvalidArgumentException If name is empty or exceeds max length
     */
    public static function fromString(string $value): self
    {
        $value = trim($value);

        if ($value === '') {
            throw new \InvalidArgumentException('Instance name cannot be empty');
        }

        if (strlen($value) < self::MIN_LENGTH) {
            throw new \InvalidArgumentException(
                sprintf('Instance name must be at least %d character(s)', self::MIN_LENGTH)
            );
        }

        if (strlen($value) > self::MAX_LENGTH) {
            throw new \InvalidArgumentException(
                sprintf('Instance name cannot exceed %d characters', self::MAX_LENGTH)
            );
        }

        return new self($value);
    }

    /**
     * Get the instance name value.
     */
    public function toString(): string
    {
        return $this->value;
    }

    /**
     * Magic toString for automatic string conversion.
     */
    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * Check equality with another InstanceName.
     */
    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * Get the length of the instance name.
     */
    public function getLength(): int
    {
        return strlen($this->value);
    }
}
