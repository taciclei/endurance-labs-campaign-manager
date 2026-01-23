<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Event;

use Symfony\Contracts\EventDispatcher\Event;

/**
 * Domain Event: Channel was removed from campaign.
 *
 * Dispatched when a channel is removed from a campaign.
 * Listeners can:
 * - Archive channel statistics
 * - Send cleanup notifications
 * - Update campaign totals
 */
final class ChannelRemoved extends Event
{
    public const NAME = 'campaign_management.channel.removed';

    public function __construct(
        public readonly int $channelId,
        public readonly string $channelName,
        public readonly int $campaignId,
        public readonly string $campaignName,
        public readonly int $totalClicksBeforeRemoval,
        public readonly \DateTimeImmutable $removedAt,
        public readonly ?int $removedBy = null,
    ) {}

    public function toArray(): array
    {
        return [
            'channelId' => $this->channelId,
            'channelName' => $this->channelName,
            'campaignId' => $this->campaignId,
            'campaignName' => $this->campaignName,
            'totalClicksBeforeRemoval' => $this->totalClicksBeforeRemoval,
            'removedAt' => $this->removedAt->format(\DateTimeInterface::ATOM),
            'removedBy' => $this->removedBy,
        ];
    }
}
