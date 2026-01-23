<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Repository;

use App\Tenant\Domain\Model\CompanyInterface;
use App\Tenant\Domain\Model\UserInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;

/**
 * User Repository Interface.
 *
 * Extends Sylius RepositoryInterface for standard CRUD operations.
 */
interface UserRepositoryInterface extends RepositoryInterface
{
    public function findByEmail(string $email): ?UserInterface;

    /**
     * @return array<UserInterface>
     */
    public function findByCompany(CompanyInterface $company): array;

    /**
     * @return array<UserInterface>
     */
    public function findActiveByCompany(CompanyInterface $company): array;

    /**
     * Save (persist and flush) a user entity.
     */
    public function save(UserInterface $user): void;
}
