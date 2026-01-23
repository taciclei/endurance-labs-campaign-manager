<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\Security;

use App\Tenant\Domain\Model\User;
use App\Tenant\Domain\Model\UserInterface;
use App\Tenant\Domain\Model\ValueObject\Email;
use App\Tenant\Domain\Repository\UserRepositoryInterface;
use App\Tenant\Infrastructure\Sylius\Factory\UserFactory;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\AttributesBasedUserProviderInterface;
use Symfony\Component\Security\Core\User\UserInterface as SymfonyUserInterface;

/**
 * OIDC User Provider using DDD architecture.
 *
 * Handles user authentication from OIDC tokens and auto-creates users on first login.
 *
 * @implements AttributesBasedUserProviderInterface<SymfonyUserInterface|UserInterface>
 */
final readonly class OidcUserProvider implements AttributesBasedUserProviderInterface
{
    public function __construct(
        private ManagerRegistry $registry,
        private UserRepositoryInterface $repository,
        private UserFactory $userFactory
    ) {
    }

    public function refreshUser(SymfonyUserInterface $user): SymfonyUserInterface
    {
        $manager = $this->registry->getManagerForClass($user::class);
        if (!$manager) {
            throw new UnsupportedUserException(\sprintf('User class "%s" not supported.', $user::class));
        }

        $manager->refresh($user);

        return $user;
    }

    public function supportsClass(string $class): bool
    {
        return User::class === $class || is_subclass_of($class, UserInterface::class);
    }

    /**
     * Create or load User on OIDC authentication.
     *
     * This method:
     * 1. Tries to find existing user by email
     * 2. If not found and OIDC attributes present, creates new user
     * 3. Activates user on first login
     */
    public function loadUserByIdentifier(string $identifier, array $attributes = []): SymfonyUserInterface
    {
        // Try to find existing user
        $user = $this->repository->findByEmail($identifier);

        // If user exists, activate if needed and return
        if ($user) {
            if (!$user->isActive()) {
                $user->activate();
                $this->repository->add($user);
            }
            return $user;
        }

        // If user doesn't exist but no OIDC attributes, can't create
        if (empty($attributes)) {
            throw new UnsupportedUserException(
                sprintf('User with email "%s" not found and no OIDC attributes to create.', $identifier)
            );
        }

        // Validate required OIDC attributes
        if (!isset($attributes['given_name'])) {
            throw new UnsupportedUserException('Property "given_name" is missing in OIDC token attributes.');
        }

        if (!isset($attributes['family_name'])) {
            throw new UnsupportedUserException('Property "family_name" is missing in OIDC token attributes.');
        }

        // Create new user from OIDC attributes using factory
        $email = Email::fromString($identifier);
        $newUser = $this->userFactory->createNew();
        $newUser->setEmail($email->toString());
        $newUser->setFirstName($attributes['given_name']);
        $newUser->setLastName($attributes['family_name']);

        // Extract roles from OIDC token if present
        if (isset($attributes['roles']) && is_array($attributes['roles'])) {
            $newUser->setRoles($attributes['roles']);
        }

        // Auto-activate on first OIDC login
        $newUser->activate();

        // Persist new user
        $this->repository->add($newUser);

        return $newUser;
    }
}
