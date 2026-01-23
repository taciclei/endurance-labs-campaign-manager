<?php

declare(strict_types=1);

namespace App\Tests\CampaignManagement\Infrastructure\EventSubscriber;

use App\CampaignManagement\Domain\Event\CampaignCreated;
use App\CampaignManagement\Domain\Event\CampaignPublished;
use App\CampaignManagement\Domain\Event\CampaignStatusChanged;
use App\CampaignManagement\Infrastructure\EventSubscriber\CampaignEventSubscriber;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests for CampaignEventSubscriber.
 */
final class CampaignEventSubscriberTest extends TestCase
{
    private LoggerInterface $logger;
    private CampaignEventSubscriber $subscriber;

    protected function setUp(): void
    {
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->subscriber = new CampaignEventSubscriber($this->logger);
    }

    public function testGetSubscribedEventsReturnsCorrectMapping(): void
    {
        $events = CampaignEventSubscriber::getSubscribedEvents();

        $this->assertIsArray($events);
        $this->assertArrayHasKey(CampaignCreated::NAME, $events);
        $this->assertArrayHasKey(CampaignPublished::NAME, $events);
        $this->assertArrayHasKey(CampaignStatusChanged::NAME, $events);
        $this->assertEquals('onCampaignCreated', $events[CampaignCreated::NAME]);
        $this->assertEquals('onCampaignPublished', $events[CampaignPublished::NAME]);
        $this->assertEquals('onCampaignStatusChanged', $events[CampaignStatusChanged::NAME]);
    }

    public function testOnCampaignCreatedLogsEvent(): void
    {
        $event = new CampaignCreated(
            campaignId: 42,
            campaignName: 'Test Campaign',
            companyId: 1,
            companyName: 'Test Company',
            status: 'draft',
            createdAt: new \DateTimeImmutable('2026-01-17 14:30:00'),
            createdBy: 12,
        );

        $this->logger->expects($this->once())
            ->method('info')
            ->with(
                'Campaign created',
                $this->callback(function (array $context) {
                    return $context['campaign_id'] === 42
                        && $context['campaign_name'] === 'Test Campaign'
                        && $context['company_id'] === 1
                        && $context['company_name'] === 'Test Company'
                        && $context['status'] === 'draft'
                        && $context['created_by'] === 12;
                })
            );

        $this->subscriber->onCampaignCreated($event);
    }

    public function testOnCampaignPublishedLogsEvent(): void
    {
        $event = new CampaignPublished(
            campaignId: 42,
            campaignName: 'Black Friday 2026',
            companyId: 5,
            totalChannels: 6,
            startDate: new \DateTimeImmutable('2026-11-20 00:00:00'),
            endDate: new \DateTimeImmutable('2026-11-30 23:59:59'),
            publishedAt: new \DateTimeImmutable('2026-01-17 15:00:00'),
            publishedBy: 12,
        );

        $this->logger->expects($this->once())
            ->method('info')
            ->with(
                'Campaign published',
                $this->callback(function (array $context) {
                    return $context['campaign_id'] === 42
                        && $context['campaign_name'] === 'Black Friday 2026'
                        && $context['company_id'] === 5
                        && $context['total_channels'] === 6
                        && $context['published_by'] === 12;
                })
            );

        $this->subscriber->onCampaignPublished($event);
    }

    public function testOnCampaignStatusChangedLogsEvent(): void
    {
        $event = new CampaignStatusChanged(
            campaignId: 42,
            campaignName: 'Test Campaign',
            previousStatus: 'active',
            newStatus: 'paused',
            transition: 'pause',
            changedAt: new \DateTimeImmutable('2026-01-17 16:00:00'),
            changedBy: 12,
        );

        $this->logger->expects($this->once())
            ->method('info')
            ->with(
                'Campaign status changed',
                $this->callback(function (array $context) {
                    return $context['campaign_id'] === 42
                        && $context['campaign_name'] === 'Test Campaign'
                        && $context['previous_status'] === 'active'
                        && $context['new_status'] === 'paused'
                        && $context['transition'] === 'pause'
                        && $context['changed_by'] === 12;
                })
            );

        $this->subscriber->onCampaignStatusChanged($event);
    }

    public function testOnCampaignCreatedWithNullCreatedBy(): void
    {
        $event = new CampaignCreated(
            campaignId: 42,
            campaignName: 'Test Campaign',
            companyId: 1,
            companyName: 'Test Company',
            status: 'draft',
            createdAt: new \DateTimeImmutable(),
            createdBy: null, // No user (system-created)
        );

        $this->logger->expects($this->once())
            ->method('info')
            ->with(
                'Campaign created',
                $this->callback(function (array $context) {
                    return $context['created_by'] === null;
                })
            );

        $this->subscriber->onCampaignCreated($event);
    }

    public function testOnCampaignPublishedWithNullDates(): void
    {
        $event = new CampaignPublished(
            campaignId: 42,
            campaignName: 'Ongoing Campaign',
            companyId: 5,
            totalChannels: 3,
            startDate: null, // No specific start date
            endDate: null,   // No specific end date
            publishedAt: new \DateTimeImmutable(),
            publishedBy: 12,
        );

        $this->logger->expects($this->once())
            ->method('info')
            ->with(
                'Campaign published',
                $this->callback(function (array $context) {
                    return $context['start_date'] === null
                        && $context['end_date'] === null;
                })
            );

        $this->subscriber->onCampaignPublished($event);
    }

    public function testEventToArrayFormat(): void
    {
        $event = new CampaignCreated(
            campaignId: 42,
            campaignName: 'Test Campaign',
            companyId: 1,
            companyName: 'Test Company',
            status: 'draft',
            createdAt: new \DateTimeImmutable('2026-01-17 14:30:00'),
            createdBy: 12,
        );

        $array = $event->toArray();

        $this->assertIsArray($array);
        $this->assertArrayHasKey('campaignId', $array);
        $this->assertArrayHasKey('campaignName', $array);
        $this->assertArrayHasKey('createdAt', $array);
        $this->assertEquals(42, $array['campaignId']);
        $this->assertEquals('Test Campaign', $array['campaignName']);
        // ISO 8601 format
        $this->assertStringContainsString('2026-01-17', $array['createdAt']);
    }
}
