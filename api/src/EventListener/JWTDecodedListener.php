<?php

declare(strict_types=1);

namespace App\EventListener;

use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTDecodedEvent;

/**
 * Lit les rôles depuis le payload JWT et les restaure.
 */
final class JWTDecodedListener
{
    public function onJWTDecoded(JWTDecodedEvent $event): void
    {
        $payload = $event->getPayload();

        // S'assurer que les rôles sont présents dans le payload
        if (!isset($payload['roles'])) {
            $payload['roles'] = ['ROLE_USER'];
            $event->setPayload($payload);
        }
    }
}
