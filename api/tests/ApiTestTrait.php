<?php

declare(strict_types=1);

namespace App\Tests;

use App\Tenant\Infrastructure\DataFixtures\Factory\TenantUserFactory;
use App\Tenant\Domain\Model\User;
use App\Service\JwtTokenGenerator;

/**
 * Trait pour faciliter les tests API avec authentification JWT.
 */
trait ApiTestTrait
{
    /**
     * Crée un token JWT valide pour les tests.
     */
    protected static function createAccessToken(string $email = 'admin@example.com', array $roles = ['OIDC_USER']): string
    {
        $container = static::getContainer();

        // Récupérer l'utilisateur depuis la base de données via Doctrine DQL
        $em = $container->get('doctrine')->getManager();
        $query = $em->createQuery('SELECT u FROM App\Tenant\Domain\Model\User u WHERE u.email = :email')
            ->setParameter('email', $email)
            ->setMaxResults(1);

        $users = $query->getResult();
        $user = !empty($users) ? $users[0] : null;

        // Si l'utilisateur n'existe pas, le créer avec TenantUserFactory
        if (!$user instanceof User) {
            $proxy = TenantUserFactory::new()
                ->with([
                    'email' => $email,
                    'firstName' => 'Test',
                    'lastName' => 'User',
                    'roles' => $roles,
                    'company' => null,
                    'active' => true,
                ])
                ->create();

            $user = $proxy->_real();

            // Force flush to ensure user is in database
            $em = $container->get('doctrine')->getManager();
            $em->flush();
            $em->clear();

            // Re-fetch user from database to ensure it's properly managed
            $query = $em->createQuery('SELECT u FROM App\Tenant\Domain\Model\User u WHERE u.email = :email')
                ->setParameter('email', $email)
                ->setMaxResults(1);

            $users = $query->getResult();
            $user = !empty($users) ? $users[0] : null;

            if (!$user instanceof User) {
                throw new \RuntimeException(sprintf('Failed to create user with email "%s"', $email));
            }
        }

        // Vérifier que l'utilisateur a les bons rôles
        if (!in_array('OIDC_SUPER_ADMIN', $user->getRoles(), true) && in_array('OIDC_SUPER_ADMIN', $roles, true)) {
            throw new \RuntimeException(sprintf(
                'User %s should have OIDC_SUPER_ADMIN role but has: %s',
                $user->getEmail(),
                implode(', ', $user->getRoles())
            ));
        }

        // Générer le token JWT
        /** @var JwtTokenGenerator $jwtGenerator */
        $jwtGenerator = $container->get(JwtTokenGenerator::class);

        return $jwtGenerator->generateOidcToken($user);
    }

    /**
     * Crée un token pour un super admin.
     */
    protected static function createSuperAdminToken(): string
    {
        return self::createAccessToken('admin@example.com', ['OIDC_SUPER_ADMIN', 'OIDC_USER']);
    }

    /**
     * Crée un token pour un client.
     */
    protected static function createClientToken(string $email = 'demo@demo.com'): string
    {
        return self::createAccessToken($email, ['OIDC_USER']);
    }

    /**
     * Génère un token JWT pour un utilisateur donné.
     */
    protected static function generateToken(User $user): string
    {
        $container = static::getContainer();

        /** @var JwtTokenGenerator $jwtGenerator */
        $jwtGenerator = $container->get(JwtTokenGenerator::class);

        return $jwtGenerator->generateOidcToken($user);
    }
}
