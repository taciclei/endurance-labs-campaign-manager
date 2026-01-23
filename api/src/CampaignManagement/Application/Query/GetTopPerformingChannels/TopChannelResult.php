<?php

declare(strict_types=1);

namespace App\CampaignManagement\Application\Query\GetTopPerformingChannels;

/**
 * Result DTO for top performing channel.
 */
final readonly class TopChannelResult
{
    public function __construct(
        public int $channelId,
        public string $channelName,
        public string $channelType,
        public string $bitlink,
        public int $campaignId,
        public string $campaignName,
        public string $companyName,
        public int $totalClicks,
        public int $ranking,
    ) {}
}
