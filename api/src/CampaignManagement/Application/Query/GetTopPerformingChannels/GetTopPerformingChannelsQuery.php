<?php

declare(strict_types=1);

namespace App\CampaignManagement\Application\Query\GetTopPerformingChannels;

/**
 * Query to retrieve top performing channels by click count.
 */
final readonly class GetTopPerformingChannelsQuery
{
    public function __construct(
        public ?int $companyId = null,
        public ?int $campaignId = null,
        public int $limit = 10,
        public ?\DateTimeImmutable $startDate = null,
        public ?\DateTimeImmutable $endDate = null,
        public ?string $channelType = null,
    ) {}
}
