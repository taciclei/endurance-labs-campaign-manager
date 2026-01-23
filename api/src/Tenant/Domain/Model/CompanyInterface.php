<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Model;

use Doctrine\Common\Collections\Collection;
use Sylius\Component\Resource\Model\ResourceInterface;
use Sylius\Component\Resource\Model\TimestampableInterface;

/**
 * Interface for Company domain model (Tenant).
 *
 * Extends Sylius ResourceInterface for resource management capabilities.
 */
interface CompanyInterface extends ResourceInterface, TimestampableInterface
{
    public function getName(): ?string;

    public function setName(string $name): void;

    public function getPhone(): ?string;

    public function setPhone(?string $phone): void;

    public function getAddress(): ?string;

    public function setAddress(?string $address): void;

    public function getCity(): ?string;

    public function setCity(?string $city): void;

    public function getPostalCode(): ?string;

    public function setPostalCode(?string $postalCode): void;

    public function getCountry(): ?string;

    public function setCountry(?string $country): void;

    public function isActive(): bool;

    public function setActive(bool $active): void;

    /**
     * @return Collection<int, UserInterface>
     */
    public function getUsers(): Collection;

    public function addUser(UserInterface $user): void;

    public function removeUser(UserInterface $user): void;

    /**
     * Activate the company.
     */
    public function activate(): void;

    /**
     * Deactivate the company.
     */
    public function deactivate(): void;
}
