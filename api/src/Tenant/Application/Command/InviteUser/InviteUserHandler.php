<?php

declare(strict_types=1);

namespace App\Tenant\Application\Command\InviteUser;

use App\Tenant\Domain\Event\UserInvited;
use App\Tenant\Domain\Model\ValueObject\Email;
use App\Tenant\Domain\Repository\CompanyRepositoryInterface;
use App\Tenant\Domain\Repository\UserRepositoryInterface;
use App\Tenant\Infrastructure\Sylius\Factory\UserFactory;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Handler for InviteUserCommand.
 *
 * Uses Sylius Factory to create user instances and dispatches UserInvited event.
 */
final readonly class InviteUserHandler
{
    public function __construct(
        private UserFactory $userFactory,
        private UserRepositoryInterface $userRepository,
        private CompanyRepositoryInterface $companyRepository,
        private EventDispatcherInterface $eventDispatcher
    ) {
    }

    public function __invoke(InviteUserCommand $command): int
    {
        // Find company
        $company = $this->companyRepository->find($command->companyId);
        if (!$company) {
            throw new \DomainException(sprintf('Company with ID %d not found', $command->companyId));
        }

        // Check if email already exists
        $existingUser = $this->userRepository->findByEmail($command->email);
        if ($existingUser) {
            throw new \DomainException(sprintf('User with email %s already exists', $command->email));
        }

        // Create user using factory
        $email = Email::fromString($command->email);
        $user = $this->userFactory->createInvitation(
            $email,
            $command->firstName,
            $command->lastName,
            $company,
            $command->roles
        );

        // Persist user (Sylius Repository method)
        $this->userRepository->add($user);

        // Dispatch domain event (can be used by subscribers for email notifications via Brevo)
        $this->eventDispatcher->dispatch(
            new UserInvited(
                userId: $user->getId(),
                email: $user->getEmail()
            )
        );

        return $user->getId();
    }
}
