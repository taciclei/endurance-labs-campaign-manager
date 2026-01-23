<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Event;

use Symfony\Contracts\EventDispatcher\Event;

/**
 * Domain Event: Campaign status changed.
 *
 * Generic event dispatched for any campaign status transition.
 * More specific events (CampaignPublished, CampaignCompleted) should
 * be preferred when available.
 */
final class CampaignStatusChanged extends Event
{
    public const NAME = 'campaign_management.campaign.status_changed';

    public function __construct(
        public readonly int $campaignId,
        public readonly string $campaignName,
        public readonly string $previousStatus,
        public readonly string $newStatus,
        public readonly string $transition,
        public readonly \DateTimeImmutable $changedAt,
        public readonly ?int $changedBy = null,
    ) {}

    public function toArray(): array
    {
        return [
            'campaignId' => $this->campaignId,
            'campaignName' => $this->campaignName,
            'previousStatus' => $this->previousStatus,
            'newStatus' => $this->newStatus,
            'transition' => $this->transition,
            'changedAt' => $this->changedAt->format(\DateTimeInterface::ATOM),
            'changedBy' => $this->changedBy,
        ];
    }
}
