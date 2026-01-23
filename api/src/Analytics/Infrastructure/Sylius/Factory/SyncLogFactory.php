<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\Sylius\Factory;

use App\Analytics\Domain\Model\SyncLog;
use App\Analytics\Domain\Model\SyncLogInterface;
use App\CampaignManagement\Domain\Model\CampaignInterface;
use Sylius\Component\Resource\Factory\FactoryInterface;

/**
 * SyncLog Factory implementing Sylius FactoryInterface.
 *
 * Provides factory methods for creating SyncLog instances.
 */
class SyncLogFactory implements FactoryInterface
{
    public function createNew(): SyncLogInterface
    {
        return new SyncLog();
    }

    /**
     * Create a new sync log for manual synchronization.
     */
    public function createForManualSync(
        ?CampaignInterface $campaign = null,
        int $days = 30
    ): SyncLogInterface {
        $syncLog = new SyncLog();
        $syncLog->setType(SyncLogInterface::TYPE_MANUAL);
        $syncLog->setStatus(SyncLogInterface::STATUS_PENDING);
        $syncLog->setDays($days);

        if ($campaign !== null) {
            $syncLog->setCampaign($campaign);
        }

        return $syncLog;
    }

    /**
     * Create a new sync log for automated/scheduled synchronization.
     */
    public function createForScheduledSync(
        ?CampaignInterface $campaign = null,
        int $days = 30
    ): SyncLogInterface {
        $syncLog = new SyncLog();
        $syncLog->setType(SyncLogInterface::TYPE_SCHEDULED);
        $syncLog->setStatus(SyncLogInterface::STATUS_PENDING);
        $syncLog->setDays($days);

        if ($campaign !== null) {
            $syncLog->setCampaign($campaign);
        }

        return $syncLog;
    }

    /**
     * Create a new sync log for full campaign synchronization.
     */
    public function createForCampaign(
        CampaignInterface $campaign,
        int $days = 30,
        string $type = SyncLogInterface::TYPE_MANUAL
    ): SyncLogInterface {
        $syncLog = new SyncLog();
        $syncLog->setType($type);
        $syncLog->setStatus(SyncLogInterface::STATUS_PENDING);
        $syncLog->setCampaign($campaign);
        $syncLog->setDays($days);

        return $syncLog;
    }

    /**
     * Create a new sync log for global synchronization (all campaigns).
     */
    public function createForGlobalSync(
        int $days = 30,
        string $type = SyncLogInterface::TYPE_SCHEDULED
    ): SyncLogInterface {
        $syncLog = new SyncLog();
        $syncLog->setType($type);
        $syncLog->setStatus(SyncLogInterface::STATUS_PENDING);
        $syncLog->setDays($days);

        return $syncLog;
    }
}
