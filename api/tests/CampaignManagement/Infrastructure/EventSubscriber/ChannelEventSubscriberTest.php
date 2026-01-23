<?php

declare(strict_types=1);

namespace App\Tests\CampaignManagement\Infrastructure\EventSubscriber;

use App\CampaignManagement\Domain\Event\ChannelAdded;
use App\CampaignManagement\Domain\Event\ChannelRemoved;
use App\CampaignManagement\Infrastructure\EventSubscriber\ChannelEventSubscriber;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests for ChannelEventSubscriber.
 */
final class ChannelEventSubscriberTest extends TestCase
{
    private LoggerInterface $logger;
    private ChannelEventSubscriber $subscriber;

    protected function setUp(): void
    {
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->subscriber = new ChannelEventSubscriber($this->logger);
    }

    public function testGetSubscribedEventsReturnsCorrectMapping(): void
    {
        $events = ChannelEventSubscriber::getSubscribedEvents();

        $this->assertIsArray($events);
        $this->assertArrayHasKey(ChannelAdded::NAME, $events);
        $this->assertArrayHasKey(ChannelRemoved::NAME, $events);
        $this->assertEquals('onChannelAdded', $events[ChannelAdded::NAME]);
        $this->assertEquals('onChannelRemoved', $events[ChannelRemoved::NAME]);
    }

    public function testOnChannelAddedLogsEvent(): void
    {
        $event = new ChannelAdded(
            channelId: 128,
            channelName: 'LinkedIn Post',
            channelType: 'social_media',
            campaignId: 42,
            campaignName: 'Black Friday 2026',
            targetUrl: 'https://shop.example.com/bf2026',
            bitlink: 'bit.ly/bf2026-li',
            addedAt: new \DateTimeImmutable('2026-01-17 15:10:00'),
            addedBy: 12,
        );

        $this->logger->expects($this->once())
            ->method('info')
            ->with(
                'Channel added to campaign',
                $this->callback(function (array $context) {
                    return $context['channel_id'] === 128
                        && $context['channel_name'] === 'LinkedIn Post'
                        && $context['channel_type'] === 'social_media'
                        && $context['campaign_id'] === 42
                        && $context['campaign_name'] === 'Black Friday 2026'
                        && $context['target_url'] === 'https://shop.example.com/bf2026'
                        && $context['bitlink'] === 'bit.ly/bf2026-li'
                        && $context['added_by'] === 12;
                })
            );

        $this->subscriber->onChannelAdded($event);
    }

    public function testOnChannelRemovedLogsEvent(): void
    {
        $event = new ChannelRemoved(
            channelId: 128,
            channelName: 'Old Email Campaign',
            campaignId: 42,
            campaignName: 'Black Friday 2026',
            totalClicksBeforeRemoval: 5420,
            removedAt: new \DateTimeImmutable('2026-01-17 16:30:00'),
            removedBy: 12,
        );

        $this->logger->expects($this->once())
            ->method('info')
            ->with(
                'Channel removed from campaign',
                $this->callback(function (array $context) {
                    return $context['channel_id'] === 128
                        && $context['channel_name'] === 'Old Email Campaign'
                        && $context['campaign_id'] === 42
                        && $context['campaign_name'] === 'Black Friday 2026'
                        && $context['total_clicks_before_removal'] === 5420
                        && $context['removed_by'] === 12;
                })
            );

        $this->subscriber->onChannelRemoved($event);
    }

    public function testOnChannelAddedWithNullBitlink(): void
    {
        $event = new ChannelAdded(
            channelId: 128,
            channelName: 'Direct Link',
            channelType: 'web',
            campaignId: 42,
            campaignName: 'Test Campaign',
            targetUrl: 'https://example.com',
            bitlink: null, // No Bitlink yet
            addedAt: new \DateTimeImmutable(),
            addedBy: 12,
        );

        $this->logger->expects($this->once())
            ->method('info')
            ->with(
                'Channel added to campaign',
                $this->callback(function (array $context) {
                    return $context['bitlink'] === null;
                })
            );

        $this->subscriber->onChannelAdded($event);
    }

    public function testOnChannelAddedWithNullAddedBy(): void
    {
        $event = new ChannelAdded(
            channelId: 128,
            channelName: 'Auto-generated Channel',
            channelType: 'api',
            campaignId: 42,
            campaignName: 'Test Campaign',
            targetUrl: 'https://example.com',
            bitlink: 'bit.ly/test',
            addedAt: new \DateTimeImmutable(),
            addedBy: null, // System-generated
        );

        $this->logger->expects($this->once())
            ->method('info')
            ->with(
                'Channel added to campaign',
                $this->callback(function (array $context) {
                    return $context['added_by'] === null;
                })
            );

        $this->subscriber->onChannelAdded($event);
    }

    public function testOnChannelRemovedWithZeroClicks(): void
    {
        $event = new ChannelRemoved(
            channelId: 128,
            channelName: 'Unused Channel',
            campaignId: 42,
            campaignName: 'Test Campaign',
            totalClicksBeforeRemoval: 0, // No clicks recorded
            removedAt: new \DateTimeImmutable(),
            removedBy: 12,
        );

        $this->logger->expects($this->once())
            ->method('info')
            ->with(
                'Channel removed from campaign',
                $this->callback(function (array $context) {
                    return $context['total_clicks_before_removal'] === 0;
                })
            );

        $this->subscriber->onChannelRemoved($event);
    }

    public function testChannelAddedEventToArrayFormat(): void
    {
        $event = new ChannelAdded(
            channelId: 128,
            channelName: 'LinkedIn Post',
            channelType: 'social_media',
            campaignId: 42,
            campaignName: 'Black Friday 2026',
            targetUrl: 'https://shop.example.com/bf2026',
            bitlink: 'bit.ly/bf2026-li',
            addedAt: new \DateTimeImmutable('2026-01-17 15:10:00'),
            addedBy: 12,
        );

        $array = $event->toArray();

        $this->assertIsArray($array);
        $this->assertArrayHasKey('channelId', $array);
        $this->assertArrayHasKey('channelName', $array);
        $this->assertArrayHasKey('channelType', $array);
        $this->assertArrayHasKey('campaignId', $array);
        $this->assertArrayHasKey('targetUrl', $array);
        $this->assertArrayHasKey('bitlink', $array);
        $this->assertArrayHasKey('addedAt', $array);
        $this->assertEquals(128, $array['channelId']);
        $this->assertEquals('social_media', $array['channelType']);
        // ISO 8601 format
        $this->assertStringContainsString('2026-01-17', $array['addedAt']);
    }

    public function testChannelRemovedEventToArrayFormat(): void
    {
        $event = new ChannelRemoved(
            channelId: 128,
            channelName: 'Old Channel',
            campaignId: 42,
            campaignName: 'Test Campaign',
            totalClicksBeforeRemoval: 5420,
            removedAt: new \DateTimeImmutable('2026-01-17 16:30:00'),
            removedBy: 12,
        );

        $array = $event->toArray();

        $this->assertIsArray($array);
        $this->assertArrayHasKey('channelId', $array);
        $this->assertArrayHasKey('totalClicksBeforeRemoval', $array);
        $this->assertArrayHasKey('removedAt', $array);
        $this->assertEquals(128, $array['channelId']);
        $this->assertEquals(5420, $array['totalClicksBeforeRemoval']);
        // ISO 8601 format
        $this->assertStringContainsString('2026-01-17', $array['removedAt']);
    }
}
