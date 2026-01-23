<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\EventSubscriber;

use App\CampaignManagement\Domain\Event\CampaignCreated;
use App\CampaignManagement\Domain\Event\CampaignPublished;
use App\CampaignManagement\Domain\Event\CampaignStatusChanged;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Event Subscriber for Campaign lifecycle events.
 *
 * Handles cross-cutting concerns for campaign events:
 * - Logging campaign lifecycle transitions
 * - Sending notifications (future: email, webhooks)
 * - Updating analytics/metrics (future: integration)
 * - Audit trail (future: audit log service)
 */
final readonly class CampaignEventSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private LoggerInterface $logger,
        // Future: NotificationService $notificationService,
        // Future: AnalyticsService $analyticsService,
        // Future: AuditLogService $auditService,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            CampaignCreated::NAME => 'onCampaignCreated',
            CampaignPublished::NAME => 'onCampaignPublished',
            CampaignStatusChanged::NAME => 'onCampaignStatusChanged',
            // CampaignCompleted::NAME => 'onCampaignCompleted', // Future
        ];
    }

    /**
     * Handle campaign creation event.
     *
     * Actions performed:
     * - Log campaign creation with context
     * - Initialize campaign tracking (future)
     * - Send creation notification to team (future)
     */
    public function onCampaignCreated(CampaignCreated $event): void
    {
        $this->logger->info('Campaign created', [
            'campaign_id' => $event->campaignId,
            'campaign_name' => $event->campaignName,
            'company_id' => $event->companyId,
            'company_name' => $event->companyName,
            'status' => $event->status,
            'created_by' => $event->createdBy,
            'created_at' => $event->createdAt->format(\DateTimeInterface::ATOM),
        ]);

        // Future: Send notification to campaign team
        // $this->notificationService->notifyCampaignCreated($event);

        // Future: Initialize analytics tracking
        // $this->analyticsService->initializeCampaignTracking($event->campaignId);

        // Future: Create audit log entry
        // $this->auditService->logCampaignCreation($event);
    }

    /**
     * Handle campaign publication event (draft → active).
     *
     * Actions performed:
     * - Log campaign publication
     * - Start analytics tracking (future)
     * - Send launch notification (future)
     * - Create scheduled monitoring tasks (future)
     */
    public function onCampaignPublished(CampaignPublished $event): void
    {
        $this->logger->info('Campaign published', [
            'campaign_id' => $event->campaignId,
            'campaign_name' => $event->campaignName,
            'company_id' => $event->companyId,
            'total_channels' => $event->totalChannels,
            'start_date' => $event->startDate?->format(\DateTimeInterface::ATOM),
            'end_date' => $event->endDate?->format(\DateTimeInterface::ATOM),
            'published_by' => $event->publishedBy,
            'published_at' => $event->publishedAt->format(\DateTimeInterface::ATOM),
        ]);

        // Future: Start real-time analytics tracking
        // $this->analyticsService->startCampaignTracking($event->campaignId);

        // Future: Send launch notification to stakeholders
        // $this->notificationService->notifyCampaignLaunched($event);

        // Future: Schedule daily performance reports
        // $this->schedulerService->schedulePerformanceReports($event->campaignId);
    }

    /**
     * Handle campaign status change event.
     *
     * Actions performed:
     * - Log status transition with previous/new status
     * - Update campaign analytics state (future)
     * - Send status change notification (future)
     */
    public function onCampaignStatusChanged(CampaignStatusChanged $event): void
    {
        $this->logger->info('Campaign status changed', [
            'campaign_id' => $event->campaignId,
            'campaign_name' => $event->campaignName,
            'previous_status' => $event->previousStatus,
            'new_status' => $event->newStatus,
            'transition' => $event->transition,
            'changed_by' => $event->changedBy,
            'changed_at' => $event->changedAt->format(\DateTimeInterface::ATOM),
        ]);

        // Future: Update analytics state based on status
        // match ($event->newStatus) {
        //     'paused' => $this->analyticsService->pauseTracking($event->campaignId),
        //     'active' => $this->analyticsService->resumeTracking($event->campaignId),
        //     'archived' => $this->analyticsService->archiveCampaign($event->campaignId),
        //     default => null,
        // };

        // Future: Send status change notification
        // $this->notificationService->notifyStatusChanged($event);
    }

    /**
     * Handle campaign completion event (future).
     *
     * Actions to perform:
     * - Log campaign completion
     * - Archive campaign data
     * - Generate final performance report
     * - Send completion summary to stakeholders
     * - Clean up temporary resources
     */
    // public function onCampaignCompleted(CampaignCompleted $event): void
    // {
    //     $this->logger->info('Campaign completed', $event->toArray());
    //
    //     // Archive campaign data
    //     // $this->archiveService->archiveCampaign($event->campaignId);
    //
    //     // Generate final report
    //     // $this->reportService->generateFinalReport($event->campaignId);
    //
    //     // Send completion notification
    //     // $this->notificationService->notifyCampaignCompleted($event);
    // }
}
