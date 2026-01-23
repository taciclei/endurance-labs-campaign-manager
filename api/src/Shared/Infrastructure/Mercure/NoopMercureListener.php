<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Mercure;

/**
 * No-op Mercure listener for testing environment.
 *
 * This listener does nothing when called, avoiding Mercure publishing
 * during tests.
 */
final class NoopMercureListener
{
    public function __invoke(): void
    {
        // No-op: do nothing
    }
}
