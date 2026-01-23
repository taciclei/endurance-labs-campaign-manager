<?php

declare(strict_types=1);

namespace App\Analytics\Application\Command\SyncClicksFromBitly;

use App\CampaignManagement\Domain\Model\ChannelInterface;

/**
 * Command to synchronize clicks from Bitly API.
 *
 * This command triggers the synchronization of click data from Bitly API
 * for a specific channel or all channels.
 */
final readonly class SyncClicksFromBitlyCommand
{
    public function __construct(
        public ?ChannelInterface $channel = null,
        public ?\DateTimeImmutable $startDate = null,
        public ?\DateTimeImmutable $endDate = null,
    ) {
    }

    /**
     * Create command for syncing a specific channel.
     */
    public static function forChannel(
        ChannelInterface $channel,
        ?\DateTimeImmutable $startDate = null,
        ?\DateTimeImmutable $endDate = null
    ): self {
        return new self($channel, $startDate, $endDate);
    }

    /**
     * Create command for syncing all channels.
     */
    public static function forAllChannels(
        ?\DateTimeImmutable $startDate = null,
        ?\DateTimeImmutable $endDate = null
    ): self {
        return new self(null, $startDate, $endDate);
    }
}
