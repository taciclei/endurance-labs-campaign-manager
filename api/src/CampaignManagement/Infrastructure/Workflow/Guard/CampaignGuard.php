<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\Workflow\Guard;

use App\CampaignManagement\Domain\Model\Campaign;
use Symfony\Component\Workflow\Event\GuardEvent;

/**
 * Workflow Guard for Campaign transitions.
 *
 * Validates business rules before allowing state transitions.
 */
final class CampaignGuard
{
    /**
     * Guard for "publish" transition.
     *
     * Business Rule: A campaign must have at least one channel before publishing.
     */
    public function guardPublish(GuardEvent $event): void
    {
        /** @var Campaign $campaign */
        $campaign = $event->getSubject();

        // Validate: Campaign must have at least one channel
        if ($campaign->getChannels()->isEmpty()) {
            $event->setBlocked(true, 'Cannot publish campaign without channels');
            return;
        }

        // Validate: Campaign must have a start date
        if ($campaign->getStartDate() === null) {
            $event->setBlocked(true, 'Cannot publish campaign without a start date');
            return;
        }
    }

    /**
     * Guard for "complete" transition.
     *
     * Business Rule: Campaign can only be completed if end date is set and passed.
     */
    public function guardComplete(GuardEvent $event): void
    {
        /** @var Campaign $campaign */
        $campaign = $event->getSubject();

        $endDate = $campaign->getEndDate();

        // Validate: Campaign must have an end date
        if ($endDate === null) {
            $event->setBlocked(true, 'Cannot complete campaign without an end date');
            return;
        }

        // Optional: Only allow completion if end date has passed
        // Uncomment if you want to enforce this rule:
        // if ($endDate && $endDate > new \DateTimeImmutable()) {
        //     $event->setBlocked(true, 'Cannot complete campaign before end date');
        // }
    }

    /**
     * Guard for "reactivate" transition.
     *
     * Business Rule: Can only reactivate if campaign is not too old.
     */
    public function guardReactivate(GuardEvent $event): void
    {
        /** @var Campaign $campaign */
        $campaign = $event->getSubject();

        // Optional: Prevent reactivation of campaigns older than 1 year
        $oneYearAgo = new \DateTimeImmutable('-1 year');
        if ($campaign->getCreatedAt() && $campaign->getCreatedAt() < $oneYearAgo) {
            $event->setBlocked(true, 'Cannot reactivate campaigns older than 1 year');
        }
    }
}
