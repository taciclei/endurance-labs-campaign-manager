<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\ApiPlatform\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\CampaignManagement\Domain\Repository\ChannelRepositoryInterface;

/**
 * State Provider for Channel GET/PUT operations.
 *
 * Ensures existing entity is loaded from database and provided to denormalizer
 * for PUT operations, preserving timestamps and other managed fields.
 */
final readonly class ChannelItemProvider implements ProviderInterface
{
    public function __construct(
        private ChannelRepositoryInterface $channelRepository
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?object
    {
        $id = $uriVariables['id'] ?? null;

        if (!$id) {
            return null;
        }

        return $this->channelRepository->find($id);
    }
}
