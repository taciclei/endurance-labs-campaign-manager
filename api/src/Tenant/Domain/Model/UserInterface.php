<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Model;

use Sylius\Component\Resource\Model\ResourceInterface;
use Sylius\Component\Resource\Model\TimestampableInterface;
use Symfony\Component\Security\Core\User\UserInterface as SymfonyUserInterface;

/**
 * Interface for User domain model.
 *
 * Extends Sylius ResourceInterface for resource management capabilities.
 */
interface UserInterface extends ResourceInterface, TimestampableInterface, SymfonyUserInterface
{
    public function getEmail(): ?string;

    public function setEmail(string $email): void;

    public function getFirstName(): ?string;

    public function setFirstName(string $firstName): void;

    public function getLastName(): ?string;

    public function setLastName(string $lastName): void;

    public function getFullName(): string;

    public function getCompany(): ?CompanyInterface;

    public function setCompany(?CompanyInterface $company): void;

    /**
     * @return array<string>
     */
    public function getRoles(): array;

    /**
     * @param array<string> $roles
     */
    public function setRoles(array $roles): void;

    public function isActive(): bool;

    public function setActive(bool $active): void;

    public function isSuperAdmin(): bool;

    /**
     * Activate the user account.
     */
    public function activate(): void;

    /**
     * Deactivate the user account.
     */
    public function deactivate(): void;

    /**
     * Grant a role to the user.
     */
    public function grantRole(string $role): void;

    /**
     * Revoke a role from the user.
     */
    public function revokeRole(string $role): void;
}
