<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Event;

use Symfony\Contracts\EventDispatcher\Event;

/**
 * Domain Event: Campaign was published (draft → active).
 *
 * Dispatched when a campaign transitions from draft to active status.
 * Listeners can:
 * - Send launch notifications to team
 * - Start tracking analytics
 * - Create scheduled tasks for campaign monitoring
 */
final class CampaignPublished extends Event
{
    public const NAME = 'campaign_management.campaign.published';

    public function __construct(
        public readonly int $campaignId,
        public readonly string $campaignName,
        public readonly int $companyId,
        public readonly int $totalChannels,
        public readonly ?\DateTimeImmutable $startDate,
        public readonly ?\DateTimeImmutable $endDate,
        public readonly \DateTimeImmutable $publishedAt,
        public readonly ?int $publishedBy = null,
    ) {}

    public function toArray(): array
    {
        return [
            'campaignId' => $this->campaignId,
            'campaignName' => $this->campaignName,
            'companyId' => $this->companyId,
            'totalChannels' => $this->totalChannels,
            'startDate' => $this->startDate?->format(\DateTimeInterface::ATOM),
            'endDate' => $this->endDate?->format(\DateTimeInterface::ATOM),
            'publishedAt' => $this->publishedAt->format(\DateTimeInterface::ATOM),
            'publishedBy' => $this->publishedBy,
        ];
    }
}
