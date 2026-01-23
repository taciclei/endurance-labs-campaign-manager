<?php

declare(strict_types=1);

namespace App\Tests\Api\Campaign;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\CampaignFactory;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\ChannelFactory;
use App\Analytics\Infrastructure\DataFixtures\Factory\ClickFactory;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantCompanyFactory;
use App\Tests\ApiTestTrait;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Tests for GET /campaigns/{id}/stats endpoint.
 */
final class CampaignStatsTest extends ApiTestCase
{
    use ApiTestTrait;
    use Factories;
    use ResetDatabase;

    public function testGetStatsAsAnonymousFails(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        $response = static::createClient()->request('GET', '/campaigns/' . $campaign->getId() . '/stats');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testGetStatsWithoutFiltering(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne([
            'name' => 'Test Campaign',
            'status' => 'active',
            'company' => $company,
        ]);

        // Create channels with clicks
        $channel1 = ChannelFactory::createOne([
            'name' => 'LinkedIn',
            'campaign' => $campaign,
            'typeValue' => 'social_media',
        ]);

        $channel2 = ChannelFactory::createOne([
            'name' => 'Email Newsletter',
            'campaign' => $campaign,
            'typeValue' => 'email',
        ]);

        // Create clicks for channels
        ClickFactory::createOne([
            'channel' => $channel1,
            'clickedAt' => new \DateTimeImmutable('-10 days'),
            'count' => 100,
            'country' => 'FR',
        ]);

        ClickFactory::createOne([
            'channel' => $channel1,
            'clickedAt' => new \DateTimeImmutable('-5 days'),
            'count' => 50,
            'country' => 'BE',
        ]);

        ClickFactory::createOne([
            'channel' => $channel2,
            'clickedAt' => new \DateTimeImmutable('-3 days'),
            'count' => 30,
            'country' => 'FR',
        ]);

        $response = static::createClient()->request('GET', '/campaigns/' . $campaign->getId() . '/stats', [
            'auth_bearer' => static::createClientToken(),
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/ld+json; charset=utf-8');
        $this->assertJsonContains([
            'campaignName' => 'Test Campaign',
            'status' => 'active',
            'totalClicks' => 180, // 100 + 50 + 30
            'totalChannels' => 2,
        ]);

        $data = $response->toArray();

        // Verify channel breakdown is included by default
        $this->assertArrayHasKey('channelBreakdown', $data);
        $this->assertCount(2, $data['channelBreakdown']);

        // Verify sorting by clicks descending
        $this->assertEquals('LinkedIn', $data['channelBreakdown'][0]['channelName']);
        $this->assertEquals(150, $data['channelBreakdown'][0]['totalClicks']);
        $this->assertEquals('Email Newsletter', $data['channelBreakdown'][1]['channelName']);
        $this->assertEquals(30, $data['channelBreakdown'][1]['totalClicks']);
    }

    public function testGetStatsWithDateFiltering(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        $channel = ChannelFactory::createOne(['campaign' => $campaign]);

        // Clicks outside date range
        ClickFactory::createOne([
            'channel' => $channel,
            'clickedAt' => new \DateTimeImmutable('-60 days'),
            'count' => 100,
        ]);

        // Clicks inside date range
        ClickFactory::createOne([
            'channel' => $channel,
            'clickedAt' => new \DateTimeImmutable('-15 days'),
            'count' => 50,
        ]);

        ClickFactory::createOne([
            'channel' => $channel,
            'clickedAt' => new \DateTimeImmutable('-5 days'),
            'count' => 25,
        ]);

        $startDate = (new \DateTimeImmutable('-30 days'))->format(\DateTimeInterface::ATOM);
        $endDate = (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM);

        $response = static::createClient()->request('GET', '/campaigns/' . $campaign->getId() . '/stats', [
            'auth_bearer' => static::createClientToken(),
            'query' => [
                'startDate' => $startDate,
                'endDate' => $endDate,
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertJsonContains([
            'totalClicks' => 75, // Only 50 + 25 (100 excluded)
        ]);

        $data = $response->toArray();
        $this->assertEquals($startDate, $data['queryStartDate']);
        $this->assertEquals($endDate, $data['queryEndDate']);
    }

    public function testGetStatsWithoutChannelBreakdown(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        $channel = ChannelFactory::createOne(['campaign' => $campaign]);

        ClickFactory::createOne([
            'channel' => $channel,
            'count' => 100,
        ]);

        $response = static::createClient()->request('GET', '/campaigns/' . $campaign->getId() . '/stats', [
            'auth_bearer' => static::createClientToken(),
            'query' => [
                'includeChannels' => false,
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $data = $response->toArray();

        $this->assertArrayHasKey('channelBreakdown', $data);
        $this->assertEmpty($data['channelBreakdown']);
    }

    public function testGetStatsWithGeographicData(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        $channel = ChannelFactory::createOne(['campaign' => $campaign]);

        ClickFactory::createOne([
            'channel' => $channel,
            'count' => 100,
            'country' => 'FR',
        ]);

        ClickFactory::createOne([
            'channel' => $channel,
            'count' => 50,
            'country' => 'BE',
        ]);

        ClickFactory::createOne([
            'channel' => $channel,
            'count' => 30,
            'country' => 'FR',
        ]);

        $response = static::createClient()->request('GET', '/campaigns/' . $campaign->getId() . '/stats', [
            'auth_bearer' => static::createClientToken(),
            'query' => [
                'includeGeo' => true,
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $data = $response->toArray();

        $this->assertArrayHasKey('geographicData', $data);

        // Should be sorted by count descending
        $this->assertArrayHasKey('FR', $data['geographicData']);
        $this->assertEquals(130, $data['geographicData']['FR']); // 100 + 30
        $this->assertArrayHasKey('BE', $data['geographicData']);
        $this->assertEquals(50, $data['geographicData']['BE']);
    }

    public function testGetStatsForNonExistentCampaign(): void
    {
        $response = static::createClient()->request('GET', '/campaigns/999999/stats', [
            'auth_bearer' => static::createClientToken(),
        ]);

        $this->assertResponseStatusCodeSame(500);
    }

    public function testGetStatsPercentageCalculation(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        $channel1 = ChannelFactory::createOne([
            'name' => 'Channel A',
            'campaign' => $campaign,
        ]);

        $channel2 = ChannelFactory::createOne([
            'name' => 'Channel B',
            'campaign' => $campaign,
        ]);

        ClickFactory::createOne([
            'channel' => $channel1,
            'count' => 75,
        ]);

        ClickFactory::createOne([
            'channel' => $channel2,
            'count' => 25,
        ]);

        $response = static::createClient()->request('GET', '/campaigns/' . $campaign->getId() . '/stats', [
            'auth_bearer' => static::createClientToken(),
        ]);

        $this->assertResponseIsSuccessful();
        $data = $response->toArray();

        // Channel A should be 75% (75/100)
        $this->assertEquals(75.0, $data['channelBreakdown'][0]['percentageOfTotal']);

        // Channel B should be 25% (25/100)
        $this->assertEquals(25.0, $data['channelBreakdown'][1]['percentageOfTotal']);
    }
}
