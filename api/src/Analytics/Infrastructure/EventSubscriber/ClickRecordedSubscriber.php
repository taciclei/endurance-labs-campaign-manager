<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\EventSubscriber;

use App\Analytics\Domain\Event\ClickRecorded;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Event Subscriber for ClickRecorded domain events.
 *
 * Handles side effects when a click is recorded:
 * - Logging for audit trail
 * - Real-time updates via Mercure (future)
 * - Stats cache invalidation (future)
 */
final readonly class ClickRecordedSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private LoggerInterface $logger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ClickRecorded::class => [
                ['onClickRecorded', 10], // Priority 10
            ],
        ];
    }

    public function onClickRecorded(ClickRecorded $event): void
    {
        $this->logger->info('Click recorded', [
            'click_id' => $event->getClick()->getId(),
            'channel_id' => $event->getChannelId(),
            'count' => $event->getClickCount(),
            'country' => $event->getCountry(),
            'clicked_at' => $event->getClick()->getClickedAt()->format('Y-m-d H:i:s'),
        ]);

        // Future improvements:
        // - Invalidate campaign stats cache
        // - Publish to Mercure hub for real-time updates
        // - Update materialized views
    }
}
