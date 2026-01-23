<?php

declare(strict_types=1);

namespace App\Tenant\Application\Command\InviteUser;

/**
 * Command for inviting a new user.
 */
final readonly class InviteUserCommand
{
    /**
     * @param array<string> $roles
     */
    public function __construct(
        public string $email,
        public string $firstName,
        public string $lastName,
        public int $companyId,
        public array $roles = []
    ) {
    }
}
