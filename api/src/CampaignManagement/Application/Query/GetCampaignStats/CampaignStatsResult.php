<?php

declare(strict_types=1);

namespace App\CampaignManagement\Application\Query\GetCampaignStats;

/**
 * Result DTO for campaign statistics query.
 */
final readonly class CampaignStatsResult
{
    /**
     * @param array<ChannelStatsResult> $channelBreakdown
     * @param array<string, int> $geographicData
     */
    public function __construct(
        public int $campaignId,
        public string $campaignName,
        public string $status,
        public int $totalClicks,
        public int $totalChannels,
        public ?\DateTimeImmutable $startDate,
        public ?\DateTimeImmutable $endDate,
        public array $channelBreakdown = [],
        public array $geographicData = [],
        public ?\DateTimeImmutable $queryStartDate = null,
        public ?\DateTimeImmutable $queryEndDate = null,
    ) {}
}
