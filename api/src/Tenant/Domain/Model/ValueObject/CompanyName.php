<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Model\ValueObject;

/**
 * CompanyName Value Object.
 *
 * Ensures company name validity and immutability.
 */
final readonly class CompanyName
{
    private function __construct(
        private string $value
    ) {
        $this->validate();
    }

    public static function fromString(string $name): self
    {
        return new self($name);
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    private function validate(): void
    {
        $trimmed = trim($this->value);

        if (empty($trimmed)) {
            throw new \InvalidArgumentException('Company name cannot be empty');
        }

        if (strlen($trimmed) < 2) {
            throw new \InvalidArgumentException('Company name must be at least 2 characters long');
        }

        if (strlen($trimmed) > 255) {
            throw new \InvalidArgumentException('Company name is too long (max 255 characters)');
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
