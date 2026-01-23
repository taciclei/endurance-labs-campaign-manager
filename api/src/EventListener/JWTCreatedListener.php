<?php

declare(strict_types=1);

namespace App\EventListener;

use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTCreatedEvent;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Ajoute les rôles de l'utilisateur dans le payload JWT.
 */
final class JWTCreatedListener
{
    public function onJWTCreated(JWTCreatedEvent $event): void
    {
        $user = $event->getUser();

        if (!$user instanceof UserInterface) {
            return;
        }

        $payload = $event->getData();

        // Ajouter les rôles de l'utilisateur au payload
        $payload['roles'] = $user->getRoles();

        $event->setData($payload);
    }
}
