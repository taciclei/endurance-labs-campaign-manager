<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\Sylius\Factory;

use App\Tenant\Domain\Model\CompanyInterface;
use App\Tenant\Domain\Model\User;
use App\Tenant\Domain\Model\UserInterface;
use App\Tenant\Domain\Model\ValueObject\Email;
use Sylius\Component\Resource\Factory\FactoryInterface;

/**
 * User Factory implementing Sylius FactoryInterface.
 *
 * Provides factory methods for creating User instances.
 */
final class UserFactory implements FactoryInterface
{
    public function createNew(): UserInterface
    {
        return new User();
    }

    /**
     * Create a new user for a specific company.
     */
    public function createForCompany(CompanyInterface $company): UserInterface
    {
        $user = new User();
        $user->setCompany($company);

        return $user;
    }

    /**
     * Create a user invitation.
     */
    public function createInvitation(
        Email $email,
        string $firstName,
        string $lastName,
        CompanyInterface $company,
        array $roles = []
    ): UserInterface {
        return User::invite($email, $firstName, $lastName, $company, $roles);
    }
}
