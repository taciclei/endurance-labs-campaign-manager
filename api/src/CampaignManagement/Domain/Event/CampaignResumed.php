<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Event;

use App\CampaignManagement\Domain\Model\Campaign;

/**
 * Domain Event dispatched when a paused campaign is resumed.
 *
 * Triggered by workflow transition: paused -> active
 */
final readonly class CampaignResumed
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

    public function getOccurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
