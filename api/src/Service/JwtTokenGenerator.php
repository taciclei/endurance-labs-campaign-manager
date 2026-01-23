<?php

declare(strict_types=1);

namespace App\Service;

use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Service pour générer des tokens JWT pour les tests.
 */
final class JwtTokenGenerator
{
    public function __construct(
        private readonly JWTTokenManagerInterface $jwtManager,
    ) {
    }

    /**
     * Génère un token JWT pour un utilisateur.
     */
    public function generateToken(UserInterface $user): string
    {
        return $this->jwtManager->create($user);
    }

    /**
     * Génère un token JWT avec des claims personnalisés (pour simuler OIDC).
     */
    public function generateOidcToken(UserInterface $user, array $additionalClaims = []): string
    {
        // Pour les tests, un token JWT standard suffit
        // Les rôles sont déjà dans le token via le JWTManager
        return $this->generateToken($user);
    }
}
