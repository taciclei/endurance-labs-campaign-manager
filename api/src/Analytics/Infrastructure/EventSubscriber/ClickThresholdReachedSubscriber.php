<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\EventSubscriber;

use App\Analytics\Domain\Event\ClickThresholdReached;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Event Subscriber for ClickThresholdReached domain events.
 *
 * Handles milestone notifications when channels reach significant click counts:
 * - Logging important milestones
 * - Email notifications to campaign managers (future)
 * - Real-time alerts via Mercure (future)
 * - Analytics tracking (future)
 *
 * Example thresholds: 1000, 10000, 100000 clicks
 */
final readonly class ClickThresholdReachedSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private LoggerInterface $logger,
        // private BrevoService $brevoService, // Future: email notifications
        // private HubInterface $mercureHub, // Future: real-time notifications
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ClickThresholdReached::class => [
                ['onThresholdReached', 10], // Priority 10
            ],
        ];
    }

    public function onThresholdReached(ClickThresholdReached $event): void
    {
        $this->logger->notice('Click threshold reached - milestone achieved!', [
            'channel_id' => $event->getChannel()->getId(),
            'channel_name' => $event->getChannelName(),
            'campaign_id' => $event->getCampaignId(),
            'threshold' => $event->getThreshold(),
            'actual_count' => $event->getActualCount(),
            'occurred_at' => $event->getOccurredAt()->format('Y-m-d H:i:s'),
        ]);

        // Future improvements:
        // 1. Send email notification to campaign manager
        //    $this->sendEmailNotification($event);
        //
        // 2. Publish to Mercure for real-time dashboard alerts
        //    $this->publishToMercure($event);
        //
        // 3. Track in analytics platform (e.g., Matomo, Google Analytics)
        //    $this->trackMilestone($event);
        //
        // 4. Create notification in-app for user
        //    $this->createInAppNotification($event);
    }

    /**
     * Future implementation: Send email notification via Brevo.
     */
    // private function sendEmailNotification(ClickThresholdReached $event): void
    // {
    //     $campaign = $event->getChannel()->getCampaign();
    //     $companyUsers = $campaign->getCompany()->getUsers();
    //
    //     foreach ($companyUsers as $user) {
    //         if ($user->hasRole('CAMPAIGN_MANAGER')) {
    //             $this->brevoService->sendTemplatedEmail(
    //                 to: $user->getEmail(),
    //                 templateId: 'click_milestone',
    //                 params: [
    //                     'channel_name' => $event->getChannelName(),
    //                     'threshold' => number_format($event->getThreshold()),
    //                     'campaign_name' => $campaign->getName(),
    //                 ]
    //             );
    //         }
    //     }
    // }
}
