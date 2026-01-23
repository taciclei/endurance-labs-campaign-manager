<?php

declare(strict_types=1);

namespace App\Tests\Analytics\Infrastructure\EventSubscriber;

use App\Analytics\Domain\Event\ClickThresholdReached;
use App\Analytics\Infrastructure\EventSubscriber\ClickThresholdReachedSubscriber;
use App\CampaignManagement\Domain\Model\Channel;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class ClickThresholdReachedSubscriberTest extends TestCase
{
    public function testGetSubscribedEvents(): void
    {
        $subscribedEvents = ClickThresholdReachedSubscriber::getSubscribedEvents();

        self::assertArrayHasKey(ClickThresholdReached::class, $subscribedEvents);
        self::assertIsArray($subscribedEvents[ClickThresholdReached::class]);
        self::assertSame(['onThresholdReached', 10], $subscribedEvents[ClickThresholdReached::class][0]);
    }

    public function testOnThresholdReachedLogsNotice(): void
    {
        // Arrange
        $logger = $this->createMock(LoggerInterface::class);
        $subscriber = new ClickThresholdReachedSubscriber($logger);

        $campaign = $this->createConfiguredMock(\App\CampaignManagement\Domain\Model\Campaign::class, [
            'getId' => 5,
        ]);

        $channel = $this->createConfiguredMock(Channel::class, [
            'getId' => 10,
            'getName' => 'LinkedIn Campaign',
        ]);

        $channel->method('getCampaign')->willReturn($campaign);

        // Create real event instance (readonly final class cannot be mocked)
        $event = new ClickThresholdReached(
            $channel,
            10000,
            10050,
            new \DateTimeImmutable('2024-01-20 14:30:00')
        );

        // Assert: logger should be called with 'notice' level (important milestone)
        $logger
            ->expects(self::once())
            ->method('notice')
            ->with(
                'Click threshold reached - milestone achieved!',
                self::callback(function (array $context) {
                    return $context['channel_id'] === 10
                        && $context['channel_name'] === 'LinkedIn Campaign'
                        && $context['campaign_id'] === 5
                        && $context['threshold'] === 10000
                        && $context['actual_count'] === 10050
                        && str_contains($context['occurred_at'], '2024-01-20');
                })
            );

        // Act
        $subscriber->onThresholdReached($event);
    }

    public function testOnThresholdReachedHandlesNullCampaignId(): void
    {
        // Arrange
        $logger = $this->createMock(LoggerInterface::class);
        $subscriber = new ClickThresholdReachedSubscriber($logger);

        $channel = $this->createConfiguredMock(Channel::class, [
            'getId' => 20,
            'getName' => 'Orphan Channel',
        ]);

        $channel->method('getCampaign')->willReturn(null); // Channel without campaign

        // Create real event instance (readonly final class cannot be mocked)
        $event = new ClickThresholdReached(
            $channel,
            1000,
            1005,
            new \DateTimeImmutable('2024-01-21')
        );

        // Assert: logger should handle null campaign_id gracefully
        $logger
            ->expects(self::once())
            ->method('notice')
            ->with(
                'Click threshold reached - milestone achieved!',
                self::callback(fn(array $context) => $context['campaign_id'] === null)
            );

        // Act
        $subscriber->onThresholdReached($event);
    }

    public function testSubscriberPriority(): void
    {
        $events = ClickThresholdReachedSubscriber::getSubscribedEvents();

        // Priority should be 10 (higher = executed earlier)
        self::assertSame(10, $events[ClickThresholdReached::class][0][1]);
    }
}
