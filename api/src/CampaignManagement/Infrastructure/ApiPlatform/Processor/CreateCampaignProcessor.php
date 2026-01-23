<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\ApiPlatform\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\Validator\Exception\ValidationException;
use App\CampaignManagement\Domain\Event\CampaignCreated;
use App\CampaignManagement\Domain\Model\Campaign;
use App\CampaignManagement\Domain\Model\ValueObject\CampaignStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * API Platform Processor for creating campaigns.
 *
 * Manually creates Campaign entity from JSON request and validates before persistence.
 * Dispatches CampaignCreated domain event after successful creation.
 */
final readonly class CreateCampaignProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator,
        private EventDispatcherInterface $eventDispatcher,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        // Get the request from context
        $request = $context['request'] ?? throw new \RuntimeException('No request in context');
        if (!$request instanceof \Symfony\Component\HttpFoundation\Request) {
            throw new \RuntimeException('Invalid request object');
        }

        // Parse the JSON body
        $requestData = json_decode($request->getContent(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException('Invalid JSON: ' . json_last_error_msg());
        }

        // Create a new Campaign entity
        $campaign = new Campaign();

        // Set properties based on denormalization groups (Campaign:write:admin)
        if (isset($requestData['name'])) {
            $campaign->setName($requestData['name']);
        }
        if (isset($requestData['description'])) {
            $campaign->setDescription($requestData['description']);
        }
        if (isset($requestData['status'])) {
            $status = is_string($requestData['status'])
                ? CampaignStatus::fromString($requestData['status'])
                : $requestData['status'];
            $campaign->setStatus($status);
        }
        if (isset($requestData['startDate'])) {
            $campaign->setStartDate(new \DateTimeImmutable($requestData['startDate']));
        }
        if (isset($requestData['endDate'])) {
            $campaign->setEndDate(new \DateTimeImmutable($requestData['endDate']));
        }

        // Handle company relationship (IRI)
        if (isset($requestData['company'])) {
            // Extract ID from IRI (e.g., "/companies/1" -> 1)
            $companyIri = $requestData['company'];
            if (preg_match('/\/(\d+)$/', $companyIri, $matches)) {
                $companyId = (int) $matches[1];
                $company = $this->entityManager->getRepository(\App\Tenant\Domain\Model\Company::class)->find($companyId);
                if ($company) {
                    $campaign->setCompany($company);
                }
            }
        }

        // Validate the campaign entity
        $violations = $this->validator->validate($campaign);
        if (count($violations) > 0) {
            throw new ValidationException($violations);
        }

        // Persist the new campaign
        $this->entityManager->persist($campaign);
        $this->entityManager->flush();

        // Dispatch CampaignCreated domain event
        $company = $campaign->getCompany();
        if (!$company) {
            throw new \RuntimeException('Campaign must have a company');
        }

        $event = new CampaignCreated(
            campaignId: $campaign->getId(),
            campaignName: $campaign->getName(),
            companyId: $company->getId(),
            companyName: $company->getName(),
            status: $campaign->getStatus()->getValue(),
            createdAt: $campaign->getCreatedAt(),
            createdBy: $this->security->getUser()?->getId(),
        );

        $this->eventDispatcher->dispatch($event, CampaignCreated::NAME);

        return $campaign;
    }
}
