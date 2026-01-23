<?php

declare(strict_types=1);

namespace App\Security\Core;

use App\Tenant\Domain\Model\User;
use App\Tenant\Domain\Repository\UserRepositoryInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\AttributesBasedUserProviderInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * @implements AttributesBasedUserProviderInterface<UserInterface|User>
 */
final readonly class UserProvider implements AttributesBasedUserProviderInterface
{
    public function __construct(private ManagerRegistry $registry, private UserRepositoryInterface $repository)
    {
    }

    public function refreshUser(UserInterface $user): UserInterface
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
        return User::class === $class;
    }

    /**
     * Create or update User on login.
     */
    public function loadUserByIdentifier(string $identifier, array $attributes = []): UserInterface
    {
        $user = $this->repository->findOneBy(['email' => $identifier]);

        // Si l'utilisateur n'existe pas et qu'on n'a pas les attributs OIDC nécessaires, c'est une erreur
        if (!$user && empty($attributes)) {
            throw new UnsupportedUserException(sprintf('User with email "%s" not found.', $identifier));
        }

        // Si l'utilisateur existe déjà, le retourner (cas JWT / tests)
        if ($user) {
            return $user;
        }

        // Sinon, créer un nouvel utilisateur à partir des attributs OIDC
        $user = new User();
        $user->setEmail($identifier);

        if (!isset($attributes['given_name'])) {
            throw new UnsupportedUserException('Property "given_name" is missing in token attributes.');
        }

        $user->setFirstName($attributes['given_name']);

        if (!isset($attributes['family_name'])) {
            throw new UnsupportedUserException('Property "family_name" is missing in token attributes.');
        }

        $user->setLastName($attributes['family_name']);

        $this->repository->save($user);

        return $user;
    }
}
