<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Event;

/**
 * Domain event fired when a user is invited.
 */
final readonly class UserInvited
{
    public function __construct(
        public int $userId,
        public string $email,
        public \DateTimeImmutable $occurredOn = new \DateTimeImmutable()
    ) {
    }
}
