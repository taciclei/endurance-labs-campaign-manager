<?php

declare(strict_types=1);

namespace App\CampaignManagement\Application\Query\GetCampaignStats;

/**
 * Query to retrieve campaign statistics with optional date filtering.
 */
final readonly class GetCampaignStatsQuery
{
    public function __construct(
        public int $campaignId,
        public ?\DateTimeImmutable $startDate = null,
        public ?\DateTimeImmutable $endDate = null,
        public bool $includeChannelBreakdown = true,
        public bool $includeGeographicData = false,
    ) {}
}
