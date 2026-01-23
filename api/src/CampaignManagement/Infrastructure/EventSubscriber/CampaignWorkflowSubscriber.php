<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\EventSubscriber;

use App\CampaignManagement\Domain\Event\CampaignActivated;
use App\CampaignManagement\Domain\Event\CampaignCompleted;
use App\CampaignManagement\Domain\Event\CampaignPaused;
use App\CampaignManagement\Domain\Event\CampaignResumed;
use App\CampaignManagement\Domain\Model\Campaign;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Workflow\Event\CompletedEvent;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Workflow Event Subscriber for Campaign state transitions.
 *
 * Listens to Symfony Workflow events and dispatches corresponding Domain Events.
 */
final readonly class CampaignWorkflowSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private EventDispatcherInterface $eventDispatcher,
        private LoggerInterface $logger,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            'workflow.campaign_status.completed.activate' => 'onCampaignActivated',
            'workflow.campaign_status.completed.pause' => 'onCampaignPaused',
            'workflow.campaign_status.completed.resume' => 'onCampaignResumed',
            'workflow.campaign_status.completed.complete' => 'onCampaignCompleted',
        ];
    }

    public function onCampaignActivated(CompletedEvent $event): void
    {
        /** @var Campaign $campaign */
        $campaign = $event->getSubject();

        $this->logger->info('Campaign activated via workflow', [
            'campaign_id' => $campaign->getId(),
            'campaign_name' => $campaign->getName(),
            'transition' => 'activate',
            'from' => $event->getMarking()->getPlaces(),
        ]);

        // Dispatch Domain Event
        $this->eventDispatcher->dispatch(
            new CampaignActivated($campaign)
        );
    }

    public function onCampaignPaused(CompletedEvent $event): void
    {
        /** @var Campaign $campaign */
        $campaign = $event->getSubject();

        $this->logger->info('Campaign paused via workflow', [
            'campaign_id' => $campaign->getId(),
            'transition' => 'pause',
        ]);

        // Dispatch Domain Event
        $this->eventDispatcher->dispatch(
            new CampaignPaused($campaign)
        );
    }

    public function onCampaignResumed(CompletedEvent $event): void
    {
        /** @var Campaign $campaign */
        $campaign = $event->getSubject();

        $this->logger->info('Campaign resumed via workflow', [
            'campaign_id' => $campaign->getId(),
            'transition' => 'resume',
        ]);

        // Dispatch Domain Event
        $this->eventDispatcher->dispatch(
            new CampaignResumed($campaign)
        );
    }

    public function onCampaignCompleted(CompletedEvent $event): void
    {
        /** @var Campaign $campaign */
        $campaign = $event->getSubject();

        $this->logger->info('Campaign completed via workflow', [
            'campaign_id' => $campaign->getId(),
            'end_date' => $campaign->getEndDate()?->format('Y-m-d'),
            'transition' => 'complete',
        ]);

        // Dispatch Domain Event
        $this->eventDispatcher->dispatch(
            new CampaignCompleted($campaign)
        );
    }
}
