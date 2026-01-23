<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\ApiPlatform\Dto;

use App\CampaignManagement\Domain\Model\CampaignInterface;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * DTO Response for apply transition operation.
 */
final class ApplyTransitionResponse
{
    public function __construct(
        #[Groups(['applyTransition:read'])]
        public readonly int $id,

        #[Groups(['applyTransition:read'])]
        public readonly string $name,

        #[Groups(['applyTransition:read'])]
        public readonly string $status,

        #[Groups(['applyTransition:read'])]
        public readonly ?string $description,

        #[Groups(['applyTransition:read'])]
        public readonly ?\DateTimeImmutable $startDate,

        #[Groups(['applyTransition:read'])]
        public readonly ?\DateTimeImmutable $endDate,
    ) {
    }

    public static function fromCampaign(CampaignInterface $campaign): self
    {
        return new self(
            id: $campaign->getId(),
            name: $campaign->getName(),
            status: (string) $campaign->getStatus(),
            description: $campaign->getDescription(),
            startDate: $campaign->getStartDate(),
            endDate: $campaign->getEndDate(),
        );
    }
}
