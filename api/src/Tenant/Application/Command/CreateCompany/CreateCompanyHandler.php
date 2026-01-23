<?php

declare(strict_types=1);

namespace App\Tenant\Application\Command\CreateCompany;

use App\Tenant\Domain\Event\CompanyCreated;
use App\Tenant\Domain\Model\ValueObject\CompanyName;
use App\Tenant\Domain\Repository\CompanyRepositoryInterface;
use App\Tenant\Infrastructure\Sylius\Factory\CompanyFactory;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Handler for CreateCompanyCommand.
 *
 * Uses Sylius Factory to create company instances.
 */
final readonly class CreateCompanyHandler
{
    public function __construct(
        private CompanyFactory $companyFactory,
        private CompanyRepositoryInterface $companyRepository,
        private EventDispatcherInterface $eventDispatcher
    ) {
    }

    public function __invoke(CreateCompanyCommand $command): int
    {
        // Create company using factory
        $companyName = CompanyName::fromString($command->name);
        $company = $this->companyFactory->createWithDetails(
            $companyName,
            $command->phone,
            $command->address,
            $command->city,
            $command->postalCode,
            $command->country
        );

        // Persist company (Sylius Repository method)
        $this->companyRepository->add($company);

        // Dispatch domain event
        $this->eventDispatcher->dispatch(
            new CompanyCreated(
                companyId: $company->getId(),
                name: $company->getName()
            )
        );

        return $company->getId();
    }
}
