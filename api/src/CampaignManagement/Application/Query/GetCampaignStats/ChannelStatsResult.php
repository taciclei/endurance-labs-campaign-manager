<?php

declare(strict_types=1);

namespace App\CampaignManagement\Application\Query\GetCampaignStats;

/**
 * Result DTO for individual channel statistics.
 */
final readonly class ChannelStatsResult
{
    public function __construct(
        public int $channelId,
        public string $channelName,
        public string $channelType,
        public string $bitlink,
        public int $totalClicks,
        public float $percentageOfTotal,
    ) {}
}
