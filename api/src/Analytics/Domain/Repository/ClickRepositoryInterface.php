<?php

declare(strict_types=1);

namespace App\Analytics\Domain\Repository;

use App\Analytics\Domain\Model\ClickInterface;
use App\CampaignManagement\Domain\Model\CampaignInterface;
use App\CampaignManagement\Domain\Model\ChannelInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;

/**
 * Click Repository Interface.
 *
 * Custom methods for Click analytics repository (extends Sylius RepositoryInterface).
 */
interface ClickRepositoryInterface extends RepositoryInterface
{
    /**
     * Find all clicks for a specific channel.
     *
     * @return array<ClickInterface>
     */
    public function findByChannel(ChannelInterface $channel): array;

    /**
     * Find clicks for a channel within a date range.
     *
     * @return array<ClickInterface>
     */
    public function findByChannelAndDateRange(
        ChannelInterface $channel,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate
    ): array;

    /**
     * Find clicks for a campaign within a date range.
     *
     * @return array<ClickInterface>
     */
    public function findByCampaignAndDateRange(
        CampaignInterface $campaign,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate
    ): array;

    /**
     * Get total click count for a channel.
     */
    public function getTotalClicksByChannel(ChannelInterface $channel): int;

    /**
     * Get total click count for a campaign.
     */
    public function getTotalClicksByCampaign(CampaignInterface $campaign): int;

    /**
     * Get clicks grouped by country for a channel.
     *
     * @return array<array{country: string|null, total: int}>
     */
    public function getClicksByCountryForChannel(
        ChannelInterface $channel,
        ?\DateTimeImmutable $startDate = null,
        ?\DateTimeImmutable $endDate = null
    ): array;

    /**
     * Get clicks grouped by country for a campaign.
     *
     * @return array<array{country: string|null, total: int}>
     */
    public function getClicksByCountryForCampaign(
        CampaignInterface $campaign,
        ?\DateTimeImmutable $startDate = null,
        ?\DateTimeImmutable $endDate = null
    ): array;

    /**
     * Get daily click aggregates for a channel.
     *
     * @return array<array{date: string, total: int}>
     */
    public function getDailyClicksForChannel(
        ChannelInterface $channel,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate
    ): array;

    /**
     * Get daily click aggregates for a campaign.
     *
     * @return array<array{date: string, total: int}>
     */
    public function getDailyClicksForCampaign(
        CampaignInterface $campaign,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate
    ): array;
}
