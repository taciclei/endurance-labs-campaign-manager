<?php

declare(strict_types=1);

namespace App\CampaignManagement\Application\Query\GetTopPerformingChannels;

use App\CampaignManagement\Domain\Repository\ChannelRepositoryInterface;
use App\Tenant\Domain\Repository\CompanyRepositoryInterface;

/**
 * Handler for retrieving top performing channels.
 *
 * This handler retrieves channels sorted by click count,
 * with optional filtering by company, campaign, date range, and channel type.
 */
final readonly class GetTopPerformingChannelsHandler
{
    public function __construct(
        private ChannelRepositoryInterface $channelRepository,
        private ?CompanyRepositoryInterface $companyRepository = null,
    ) {}

    /**
     * @return array<TopChannelResult>
     */
    public function __invoke(GetTopPerformingChannelsQuery $query): array
    {
        // Get all channels (repository should handle filtering by campaign/company)
        $channels = $this->channelRepository->findAll();

        // Filter by campaign if specified
        if ($query->campaignId !== null) {
            $channels = array_filter(
                $channels,
                fn($channel) => $channel->getCampaign()->getId() === $query->campaignId
            );
        }

        // Filter by company if specified
        if ($query->companyId !== null) {
            $channels = array_filter(
                $channels,
                fn($channel) => $channel->getCampaign()->getCompany()->getId() === $query->companyId
            );
        }

        // Filter by channel type if specified
        if ($query->channelType !== null) {
            $channels = array_filter(
                $channels,
                fn($channel) => $channel->getType()->getValue() === $query->channelType
            );
        }

        // Calculate click totals for each channel
        $channelClickData = [];

        foreach ($channels as $channel) {
            $totalClicks = 0;

            foreach ($channel->getClicks() as $click) {
                // Apply date filtering if specified
                if ($query->startDate !== null && $click->getClickedAt() < $query->startDate) {
                    continue;
                }

                if ($query->endDate !== null && $click->getClickedAt() > $query->endDate) {
                    continue;
                }

                $totalClicks += $click->getCount();
            }

            $channelClickData[] = [
                'channel' => $channel,
                'clicks' => $totalClicks,
            ];
        }

        // Sort by click count descending
        usort($channelClickData, fn($a, $b) => $b['clicks'] <=> $a['clicks']);

        // Limit results
        $topChannels = array_slice($channelClickData, 0, $query->limit);

        // Build result DTOs
        $results = [];
        $ranking = 1;

        foreach ($topChannels as $data) {
            $channel = $data['channel'];
            $campaign = $channel->getCampaign();
            $company = $campaign->getCompany();

            $results[] = new TopChannelResult(
                channelId: $channel->getId(),
                channelName: $channel->getName(),
                channelType: $channel->getType()->getValue(),
                bitlink: $channel->getBitlink() ?? '',
                campaignId: $campaign->getId(),
                campaignName: $campaign->getName(),
                companyName: $company->getName(),
                totalClicks: $data['clicks'],
                ranking: $ranking++,
            );
        }

        return $results;
    }
}
