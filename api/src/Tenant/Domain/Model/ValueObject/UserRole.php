<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Model\ValueObject;

/**
 * UserRole Value Object.
 *
 * Represents a user role with validation.
 */
final readonly class UserRole
{
    public const string ROLE_USER = 'ROLE_USER';
    public const string ROLE_ADMIN = 'ROLE_ADMIN';
    public const string ROLE_SUPER_ADMIN = 'ROLE_SUPER_ADMIN';
    public const string OIDC_USER = 'OIDC_USER';
    public const string OIDC_ADMIN = 'OIDC_ADMIN';
    public const string OIDC_SUPER_ADMIN = 'OIDC_SUPER_ADMIN';

    /**
     * @var array<string>
     */
    private const array VALID_ROLES = [
        self::ROLE_USER,
        self::ROLE_ADMIN,
        self::ROLE_SUPER_ADMIN,
        self::OIDC_USER,
        self::OIDC_ADMIN,
        self::OIDC_SUPER_ADMIN,
    ];

    private function __construct(
        private string $value
    ) {
        $this->validate();
    }

    public static function fromString(string $role): self
    {
        return new self($role);
    }

    public static function user(): self
    {
        return new self(self::ROLE_USER);
    }

    public static function admin(): self
    {
        return new self(self::ROLE_ADMIN);
    }

    public static function superAdmin(): self
    {
        return new self(self::ROLE_SUPER_ADMIN);
    }

    public static function oidcUser(): self
    {
        return new self(self::OIDC_USER);
    }

    public static function oidcAdmin(): self
    {
        return new self(self::OIDC_ADMIN);
    }

    public static function oidcSuperAdmin(): self
    {
        return new self(self::OIDC_SUPER_ADMIN);
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function isSuperAdmin(): bool
    {
        return $this->value === self::ROLE_SUPER_ADMIN || $this->value === self::OIDC_SUPER_ADMIN;
    }

    public function isAdmin(): bool
    {
        return $this->value === self::ROLE_ADMIN
            || $this->value === self::OIDC_ADMIN
            || $this->isSuperAdmin();
    }

    private function validate(): void
    {
        if (!in_array($this->value, self::VALID_ROLES, true)) {
            throw new \InvalidArgumentException(
                sprintf('Invalid role: %s. Valid roles are: %s', $this->value, implode(', ', self::VALID_ROLES))
            );
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
