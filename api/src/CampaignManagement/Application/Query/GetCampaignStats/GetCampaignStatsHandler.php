<?php

declare(strict_types=1);

namespace App\CampaignManagement\Application\Query\GetCampaignStats;

use App\CampaignManagement\Domain\Repository\CampaignRepositoryInterface;

/**
 * Handler for retrieving campaign statistics.
 *
 * This handler retrieves comprehensive statistics for a campaign,
 * including click data, channel breakdown, and optional geographic information.
 */
final readonly class GetCampaignStatsHandler
{
    public function __construct(
        private CampaignRepositoryInterface $campaignRepository,
    ) {}

    public function __invoke(GetCampaignStatsQuery $query): CampaignStatsResult
    {
        $campaign = $this->campaignRepository->find($query->campaignId);

        if ($campaign === null) {
            throw new \RuntimeException("Campaign with ID {$query->campaignId} not found.");
        }

        // Calculate total clicks (with optional date filtering)
        $totalClicks = 0;
        $channelStats = [];
        $geographicData = [];

        foreach ($campaign->getChannels() as $channel) {
            $channelClicks = 0;

            foreach ($channel->getClicks() as $click) {
                // Apply date filtering if specified
                if ($query->startDate !== null && $click->getClickedAt() < $query->startDate) {
                    continue;
                }

                if ($query->endDate !== null && $click->getClickedAt() > $query->endDate) {
                    continue;
                }

                $clickCount = $click->getCount();
                $channelClicks += $clickCount;
                $totalClicks += $clickCount;

                // Aggregate geographic data if requested
                if ($query->includeGeographicData) {
                    $country = $click->getCountry() ?? 'Unknown';
                    $geographicData[$country] = ($geographicData[$country] ?? 0) + $clickCount;
                }
            }

            // Build channel breakdown if requested
            if ($query->includeChannelBreakdown) {
                $channelStats[] = new ChannelStatsResult(
                    channelId: $channel->getId(),
                    channelName: $channel->getName(),
                    channelType: $channel->getType()->getValue(),
                    bitlink: $channel->getBitlink() ?? '',
                    totalClicks: $channelClicks,
                    percentageOfTotal: $totalClicks > 0 ? ($channelClicks / $totalClicks) * 100 : 0.0,
                );
            }
        }

        // Recalculate percentages after total is known
        if ($query->includeChannelBreakdown && $totalClicks > 0) {
            $channelStats = array_map(
                fn(ChannelStatsResult $stat) => new ChannelStatsResult(
                    channelId: $stat->channelId,
                    channelName: $stat->channelName,
                    channelType: $stat->channelType,
                    bitlink: $stat->bitlink,
                    totalClicks: $stat->totalClicks,
                    percentageOfTotal: ($stat->totalClicks / $totalClicks) * 100,
                ),
                $channelStats
            );

            // Sort by total clicks descending
            usort($channelStats, fn($a, $b) => $b->totalClicks <=> $a->totalClicks);
        }

        // Sort geographic data by count descending
        if ($query->includeGeographicData) {
            arsort($geographicData);
        }

        return new CampaignStatsResult(
            campaignId: $campaign->getId(),
            campaignName: $campaign->getName(),
            status: $campaign->getStatus()->getValue(),
            totalClicks: $totalClicks,
            totalChannels: count($campaign->getChannels()),
            startDate: $campaign->getStartDate(),
            endDate: $campaign->getEndDate(),
            channelBreakdown: $channelStats,
            geographicData: $geographicData,
            queryStartDate: $query->startDate,
            queryEndDate: $query->endDate,
        );
    }
}
