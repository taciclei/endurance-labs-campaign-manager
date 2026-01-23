<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\ApiPlatform\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Doctrine\ORM\EntityManagerInterface;

/**
 * API Platform Processor for updating campaigns.
 *
 * API Platform already handles fetching the existing entity and denormalizing
 * the request data into it. We just need to persist the changes.
 * Timestamps are automatically preserved and updated by TimestampableSubscriber.
 */
final readonly class UpdateCampaignProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        // $data is already the existing Campaign entity with request data denormalized by API Platform
        // Timestamps are preserved (createdAt) and automatically updated (updatedAt) by TimestampableSubscriber
        $this->entityManager->persist($data);
        $this->entityManager->flush();

        return $data;
    }
}
