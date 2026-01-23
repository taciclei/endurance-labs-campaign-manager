<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\ApiPlatform\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\CampaignManagement\Domain\Repository\CampaignRepositoryInterface;

/**
 * Provider for loading Campaign after transition is applied.
 *
 * @implements ProviderInterface<object>
 */
final readonly class ApplyTransitionProvider implements ProviderInterface
{
    public function __construct(
        private CampaignRepositoryInterface $campaignRepository,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?object
    {
        $campaignId = (int) $uriVariables['id'];

        // Load the campaign (it was already modified by the processor)
        return $this->campaignRepository->find($campaignId);
    }
}
