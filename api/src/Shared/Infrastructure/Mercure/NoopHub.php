<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Mercure;

use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Jwt\TokenFactoryInterface;
use Symfony\Component\Mercure\Jwt\TokenProviderInterface;
use Symfony\Component\Mercure\Update;

/**
 * No-op Mercure Hub for testing environment.
 *
 * This hub does nothing when updates are published, avoiding TLS/connection
 * errors during tests.
 */
final class NoopHub implements HubInterface
{
    public function getUrl(): string
    {
        return 'http://localhost/.well-known/mercure';
    }

    public function getPublicUrl(): string
    {
        return 'http://localhost/.well-known/mercure';
    }

    public function getProvider(): TokenProviderInterface
    {
        return new class implements TokenProviderInterface {
            public function getJwt(): string
            {
                return 'noop-token';
            }
        };
    }

    public function getFactory(): TokenFactoryInterface
    {
        return new class implements TokenFactoryInterface {
            public function create(array $subscribe = [], array $publish = [], array $additionalClaims = []): string
            {
                return 'noop-token';
            }
        };
    }

    public function publish(Update $update): string
    {
        // No-op: do nothing, just return a fake ID
        return 'noop-id';
    }
}
