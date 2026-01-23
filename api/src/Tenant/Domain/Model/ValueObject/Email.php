<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Model\ValueObject;

/**
 * Email Value Object.
 *
 * Ensures email validity and immutability.
 */
final readonly class Email
{
    private function __construct(
        private string $value
    ) {
        $this->validate();
    }

    public static function fromString(string $email): self
    {
        return new self($email);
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
        if (strlen($this->value) > 255) {
            throw new \InvalidArgumentException('Email address is too long (max 255 characters)');
        }

        if (!filter_var($this->value, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException(
                sprintf('Invalid email address: %s', $this->value)
            );
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
