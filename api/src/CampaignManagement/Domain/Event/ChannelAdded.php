<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Event;

use Symfony\Contracts\EventDispatcher\Event;

/**
 * Domain Event: Channel was added to campaign.
 *
 * Dispatched when a new channel is added to a campaign.
 * Listeners can:
 * - Initialize Bitly link tracking
 * - Send team notifications
 * - Update campaign statistics
 */
final class ChannelAdded extends Event
{
    public const NAME = 'campaign_management.channel.added';

    public function __construct(
        public readonly int $channelId,
        public readonly string $channelName,
        public readonly string $channelType,
        public readonly int $campaignId,
        public readonly string $campaignName,
        public readonly string $targetUrl,
        public readonly ?string $bitlink,
        public readonly \DateTimeImmutable $addedAt,
        public readonly ?int $addedBy = null,
    ) {}

    public function toArray(): array
    {
        return [
            'channelId' => $this->channelId,
            'channelName' => $this->channelName,
            'channelType' => $this->channelType,
            'campaignId' => $this->campaignId,
            'campaignName' => $this->campaignName,
            'targetUrl' => $this->targetUrl,
            'bitlink' => $this->bitlink,
            'addedAt' => $this->addedAt->format(\DateTimeInterface::ATOM),
            'addedBy' => $this->addedBy,
        ];
    }
}
