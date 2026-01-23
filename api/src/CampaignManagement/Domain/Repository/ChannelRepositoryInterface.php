<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Repository;

use App\CampaignManagement\Domain\Model\CampaignInterface;
use App\CampaignManagement\Domain\Model\ChannelInterface;
use App\CampaignManagement\Domain\Model\ValueObject\Bitlink;
use Sylius\Component\Resource\Repository\RepositoryInterface;

/**
 * Channel Repository Interface.
 *
 * Custom methods for Channel repository (extends Sylius RepositoryInterface).
 */
interface ChannelRepositoryInterface extends RepositoryInterface
{
    /**
     * @return array<ChannelInterface>
     */
    public function findByCampaign(CampaignInterface $campaign): array;

    /**
     * Find channel by Bitlink.
     */
    public function findByBitlink(Bitlink $bitlink): ?ChannelInterface;

    /**
     * Find all channels with Bitlinks.
     *
     * @return array<ChannelInterface>
     */
    public function findAllWithBitlinks(): array;
}
