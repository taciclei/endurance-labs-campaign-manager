<?php

declare(strict_types=1);

namespace App\Tests\Analytics\Infrastructure\EventSubscriber;

use App\Analytics\Domain\Event\ClickRecorded;
use App\Analytics\Domain\Model\Click;
use App\Analytics\Infrastructure\EventSubscriber\ClickRecordedSubscriber;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class ClickRecordedSubscriberTest extends TestCase
{
    public function testGetSubscribedEvents(): void
    {
        $subscribedEvents = ClickRecordedSubscriber::getSubscribedEvents();

        self::assertArrayHasKey(ClickRecorded::class, $subscribedEvents);
        self::assertIsArray($subscribedEvents[ClickRecorded::class]);
        self::assertSame(['onClickRecorded', 10], $subscribedEvents[ClickRecorded::class][0]);
    }

    public function testOnClickRecordedLogsEvent(): void
    {
        // Arrange
        $logger = $this->createMock(LoggerInterface::class);
        $subscriber = new ClickRecordedSubscriber($logger);

        $click = $this->createConfiguredMock(Click::class, [
            'getId' => 123,
            'getCount' => 42,
            'getCountry' => 'FR',
            'getClickedAt' => new \DateTimeImmutable('2024-01-15 10:30:00'),
        ]);

        $channel = $this->createConfiguredMock(\App\CampaignManagement\Domain\Model\Channel::class, [
            'getId' => 5,
        ]);

        $click->method('getChannel')->willReturn($channel);

        // Create real event instance (readonly final class cannot be mocked)
        $event = new ClickRecorded($click);

        // Assert: logger should be called with correct context
        $logger
            ->expects(self::once())
            ->method('info')
            ->with(
                'Click recorded',
                self::callback(function (array $context) {
                    return $context['click_id'] === 123
                        && $context['channel_id'] === 5
                        && $context['count'] === 42
                        && $context['country'] === 'FR'
                        && str_contains($context['clicked_at'], '2024-01-15');
                })
            );

        // Act
        $subscriber->onClickRecorded($event);
    }

    public function testOnClickRecordedHandlesNullCountry(): void
    {
        // Arrange
        $logger = $this->createMock(LoggerInterface::class);
        $subscriber = new ClickRecordedSubscriber($logger);

        $click = $this->createConfiguredMock(Click::class, [
            'getId' => 456,
            'getCount' => 100,
            'getCountry' => null, // No country data
            'getClickedAt' => new \DateTimeImmutable('2024-01-16'),
        ]);

        $channel = $this->createConfiguredMock(\App\CampaignManagement\Domain\Model\Channel::class, [
            'getId' => 10,
        ]);

        $click->method('getChannel')->willReturn($channel);

        // Create real event instance (readonly final class cannot be mocked)
        $event = new ClickRecorded($click);

        // Assert: logger should be called with null country
        $logger
            ->expects(self::once())
            ->method('info')
            ->with(
                'Click recorded',
                self::callback(fn(array $context) => $context['country'] === null)
            );

        // Act
        $subscriber->onClickRecorded($event);
    }
}
