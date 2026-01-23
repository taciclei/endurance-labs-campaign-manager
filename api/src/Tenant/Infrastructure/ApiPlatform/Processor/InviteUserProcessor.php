<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\ApiPlatform\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Tenant\Application\Command\InviteUser\InviteUserCommand;
use App\Tenant\Application\Command\InviteUser\InviteUserHandler;
use App\Tenant\Domain\Repository\UserRepositoryInterface;

/**
 * API Platform Processor for inviting users.
 *
 * Delegates to InviteUserHandler (CQRS Command Handler).
 */
final readonly class InviteUserProcessor implements ProcessorInterface
{
    public function __construct(
        private InviteUserHandler $handler,
        private UserRepositoryInterface $repository
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        // Extract company ID from IRI or object
        $companyId = null;
        if ($data->getCompany()) {
            $companyId = is_object($data->getCompany())
                ? $data->getCompany()->getId()
                : (int) basename($data->getCompany()); // Extract ID from IRI
        }

        if (!$companyId) {
            throw new \InvalidArgumentException('Company is required for user invitation');
        }

        // Create command
        $command = new InviteUserCommand(
            email: $data->email,
            firstName: $data->firstName,
            lastName: $data->lastName,
            companyId: $companyId,
            roles: $data->getRoles()
        );

        // Execute command handler
        $userId = ($this->handler)($command);

        // Return the created user
        return $this->repository->find($userId);
    }
}
