<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\EventSubscriber;

use App\CampaignManagement\Domain\Event\ChannelAdded;
use App\CampaignManagement\Domain\Event\ChannelRemoved;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Event Subscriber for Channel events.
 *
 * Handles cross-cutting concerns for channel events:
 * - Logging channel lifecycle
 * - Initializing Bitly link tracking
 * - Sending team notifications
 * - Archiving channel statistics
 */
final readonly class ChannelEventSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private LoggerInterface $logger,
        // Future: BitlySyncService $bitlySyncService,
        // Future: NotificationService $notificationService,
        // Future: AnalyticsService $analyticsService,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            ChannelAdded::NAME => 'onChannelAdded',
            ChannelRemoved::NAME => 'onChannelRemoved',
        ];
    }

    /**
     * Handle channel added event.
     *
     * Actions performed:
     * - Log channel addition with full context
     * - Initialize Bitly link tracking (future)
     * - Send notification to campaign team (future)
     * - Update campaign statistics (future)
     */
    public function onChannelAdded(ChannelAdded $event): void
    {
        $this->logger->info('Channel added to campaign', [
            'channel_id' => $event->channelId,
            'channel_name' => $event->channelName,
            'channel_type' => $event->channelType,
            'campaign_id' => $event->campaignId,
            'campaign_name' => $event->campaignName,
            'target_url' => $event->targetUrl,
            'bitlink' => $event->bitlink,
            'added_by' => $event->addedBy,
            'added_at' => $event->addedAt->format(\DateTimeInterface::ATOM),
        ]);

        // Future: Initialize Bitly tracking for the new channel
        // if ($event->bitlink) {
        //     $this->bitlySyncService->initializeTracking(
        //         channelId: $event->channelId,
        //         bitlink: $event->bitlink
        //     );
        // }

        // Future: Send notification to campaign team
        // $this->notificationService->notifyChannelAdded($event);

        // Future: Increment campaign's total channels counter
        // $this->analyticsService->incrementCampaignChannelCount($event->campaignId);
    }

    /**
     * Handle channel removed event.
     *
     * Actions performed:
     * - Log channel removal with statistics snapshot
     * - Archive channel click statistics (future)
     * - Send cleanup notification (future)
     * - Update campaign totals (future)
     */
    public function onChannelRemoved(ChannelRemoved $event): void
    {
        $this->logger->info('Channel removed from campaign', [
            'channel_id' => $event->channelId,
            'channel_name' => $event->channelName,
            'campaign_id' => $event->campaignId,
            'campaign_name' => $event->campaignName,
            'total_clicks_before_removal' => $event->totalClicksBeforeRemoval,
            'removed_by' => $event->removedBy,
            'removed_at' => $event->removedAt->format(\DateTimeInterface::ATOM),
        ]);

        // Future: Archive channel statistics for historical records
        // $this->analyticsService->archiveChannelStats(
        //     channelId: $event->channelId,
        //     totalClicks: $event->totalClicksBeforeRemoval
        // );

        // Future: Send cleanup notification
        // $this->notificationService->notifyChannelRemoved($event);

        // Future: Update campaign statistics
        // $this->analyticsService->updateCampaignTotalsAfterChannelRemoval(
        //     campaignId: $event->campaignId,
        //     removedClicks: $event->totalClicksBeforeRemoval
        // );

        // Future: Stop Bitly tracking for removed channel
        // $this->bitlySyncService->stopTracking($event->channelId);
    }
}
