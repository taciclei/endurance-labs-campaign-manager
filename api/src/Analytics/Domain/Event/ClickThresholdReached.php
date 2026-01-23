<?php

declare(strict_types=1);

namespace App\Analytics\Domain\Event;

use App\CampaignManagement\Domain\Model\ChannelInterface;

/**
 * Domain Event emitted when a Channel reaches a configured click threshold.
 *
 * This event can trigger notifications to campaign managers about
 * significant milestones in their marketing campaigns.
 *
 * Example thresholds: 1000 clicks, 10000 clicks, 100000 clicks
 */
final readonly class ClickThresholdReached
{
    public function __construct(
        private ChannelInterface $channel,
        private int $threshold,
        private int $actualCount,
        private \DateTimeImmutable $occurredAt = new \DateTimeImmutable(),
    ) {
    }

    public function getChannel(): ChannelInterface
    {
        return $this->channel;
    }

    public function getThreshold(): int
    {
        return $this->threshold;
    }

    public function getActualCount(): int
    {
        return $this->actualCount;
    }

    public function getOccurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function getCampaignId(): ?int
    {
        return $this->channel->getCampaign()?->getId();
    }

    public function getChannelName(): string
    {
        return $this->channel->getName();
    }

    public function toArray(): array
    {
        return [
            'channel_id' => $this->channel->getId(),
            'channel_name' => $this->getChannelName(),
            'campaign_id' => $this->getCampaignId(),
            'threshold' => $this->threshold,
            'actual_count' => $this->actualCount,
            'occurred_at' => $this->occurredAt->format('Y-m-d H:i:s'),
        ];
    }
}
