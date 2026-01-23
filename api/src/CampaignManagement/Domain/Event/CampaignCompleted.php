<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Event;

use App\CampaignManagement\Domain\Model\Campaign;

/**
 * Domain Event dispatched when a campaign is completed.
 *
 * Triggered by workflow transition: [active, paused] -> completed
 */
final readonly class CampaignCompleted
{
    public function __construct(
        private Campaign $campaign,
        private \DateTimeImmutable $occurredAt = new \DateTimeImmutable(),
    ) {}

    public function getCampaign(): Campaign
    {
        return $this->campaign;
    }

    public function getCampaignId(): int
    {
        return $this->campaign->getId();
    }

    public function getEndDate(): ?\DateTimeImmutable
    {
        return $this->campaign->getEndDate();
    }

    public function getOccurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
