<?php

declare(strict_types=1);

namespace App\Security\Voter;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Voter simple pour les tests qui vérifie les rôles depuis le token Symfony.
 * Remplace OidcRoleVoter en environnement de test.
 */
final class TestRoleVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        // Supporte les rôles OIDC_* et ROLE_* pour les tests
        return (str_starts_with($attribute, 'OIDC_') || str_starts_with($attribute, 'ROLE_')) && empty($subject);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        // Vérifier que l'utilisateur est authentifié
        if (!$token->getUser() instanceof UserInterface) {
            return false;
        }

        // Vérifier si l'utilisateur a le rôle demandé
        return in_array($attribute, $token->getRoleNames(), true);
    }
}
