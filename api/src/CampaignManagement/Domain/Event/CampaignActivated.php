<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Event;

use App\CampaignManagement\Domain\Model\Campaign;

/**
 * Domain Event dispatched when a campaign is activated.
 *
 * Triggered by workflow transition: draft -> active
 */
final readonly class CampaignActivated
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

    public function getCampaignName(): string
    {
        return $this->campaign->getName();
    }

    public function getOccurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
