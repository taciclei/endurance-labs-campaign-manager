<?php

declare(strict_types=1);

namespace App\Tests\Api\Channel;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\CampaignFactory;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\ChannelFactory;
use App\Analytics\Infrastructure\DataFixtures\Factory\ClickFactory;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantCompanyFactory;
use App\Tests\ApiTestTrait;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Tests for GET /channels/top-performing endpoint.
 */
final class TopPerformingChannelsTest extends ApiTestCase
{
    use ApiTestTrait;
    use Factories;
    use ResetDatabase;

    public function testGetTopChannelsAsAnonymousFails(): void
    {
        $response = static::createClient()->request('GET', '/channels/top-performing');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testGetTopChannelsGlobal(): void
    {
        $company1 = TenantCompanyFactory::createOne(['name' => 'Company A']);
        $company2 = TenantCompanyFactory::createOne(['name' => 'Company B']);

        $campaign1 = CampaignFactory::createOne(['name' => 'Campaign 1', 'company' => $company1]);
        $campaign2 = CampaignFactory::createOne(['name' => 'Campaign 2', 'company' => $company2]);

        // Channel with 150 clicks (should be #1)
        $channel1 = ChannelFactory::createOne([
            'name' => 'Best Channel',
            'campaign' => $campaign1,
            'typeValue' => 'social_media',
        ]);
        ClickFactory::createOne(['channel' => $channel1, 'count' => 150]);

        // Channel with 100 clicks (should be #2)
        $channel2 = ChannelFactory::createOne([
            'name' => 'Second Channel',
            'campaign' => $campaign2,
            'typeValue' => 'email',
        ]);
        ClickFactory::createOne(['channel' => $channel2, 'count' => 100]);

        // Channel with 50 clicks (should be #3)
        $channel3 = ChannelFactory::createOne([
            'name' => 'Third Channel',
            'campaign' => $campaign1,
            'typeValue' => 'web',
        ]);
        ClickFactory::createOne(['channel' => $channel3, 'count' => 50]);

        $response = static::createClient()->request('GET', '/channels/top-performing', [
            'auth_bearer' => static::createClientToken(),
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/ld+json; charset=utf-8');

        $data = $response->toArray();
        $this->assertArrayHasKey('hydra:member', $data);

        $channels = $data['hydra:member'];
        $this->assertCount(3, $channels);

        // Verify ranking order
        $this->assertEquals('Best Channel', $channels[0]['channelName']);
        $this->assertEquals(1, $channels[0]['ranking']);
        $this->assertEquals(150, $channels[0]['totalClicks']);

        $this->assertEquals('Second Channel', $channels[1]['channelName']);
        $this->assertEquals(2, $channels[1]['ranking']);
        $this->assertEquals(100, $channels[1]['totalClicks']);

        $this->assertEquals('Third Channel', $channels[2]['channelName']);
        $this->assertEquals(3, $channels[2]['ranking']);
        $this->assertEquals(50, $channels[2]['totalClicks']);
    }

    public function testGetTopChannelsWithLimit(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        // Create 5 channels with different click counts
        for ($i = 5; $i > 0; $i--) {
            $channel = ChannelFactory::createOne([
                'name' => "Channel {$i}",
                'campaign' => $campaign,
            ]);
            ClickFactory::createOne(['channel' => $channel, 'count' => $i * 10]);
        }

        $response = static::createClient()->request('GET', '/channels/top-performing', [
            'auth_bearer' => static::createClientToken(),
            'query' => [
                'limit' => 3,
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $data = $response->toArray();

        // Should only return top 3
        $this->assertCount(3, $data['hydra:member']);
        $this->assertEquals(50, $data['hydra:member'][0]['totalClicks']);
        $this->assertEquals(40, $data['hydra:member'][1]['totalClicks']);
        $this->assertEquals(30, $data['hydra:member'][2]['totalClicks']);
    }

    public function testGetTopChannelsFilteredByCompany(): void
    {
        $company1 = TenantCompanyFactory::createOne(['name' => 'Company A']);
        $company2 = TenantCompanyFactory::createOne(['name' => 'Company B']);

        $campaign1 = CampaignFactory::createOne(['company' => $company1]);
        $campaign2 = CampaignFactory::createOne(['company' => $company2]);

        // Company 1 channel
        $channel1 = ChannelFactory::createOne([
            'name' => 'Company A Channel',
            'campaign' => $campaign1,
        ]);
        ClickFactory::createOne(['channel' => $channel1, 'count' => 100]);

        // Company 2 channel
        $channel2 = ChannelFactory::createOne([
            'name' => 'Company B Channel',
            'campaign' => $campaign2,
        ]);
        ClickFactory::createOne(['channel' => $channel2, 'count' => 150]);

        $response = static::createClient()->request('GET', '/channels/top-performing', [
            'auth_bearer' => static::createClientToken(),
            'query' => [
                'companyId' => $company1->getId(),
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $data = $response->toArray();

        // Should only return Company A channel
        $this->assertCount(1, $data['hydra:member']);
        $this->assertEquals('Company A Channel', $data['hydra:member'][0]['channelName']);
        $this->assertEquals('Company A', $data['hydra:member'][0]['companyName']);
    }

    public function testGetTopChannelsFilteredByCampaign(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign1 = CampaignFactory::createOne(['name' => 'Campaign 1', 'company' => $company]);
        $campaign2 = CampaignFactory::createOne(['name' => 'Campaign 2', 'company' => $company]);

        // Campaign 1 channels
        $channel1 = ChannelFactory::createOne(['campaign' => $campaign1]);
        ClickFactory::createOne(['channel' => $channel1, 'count' => 100]);

        // Campaign 2 channels
        $channel2 = ChannelFactory::createOne(['campaign' => $campaign2]);
        ClickFactory::createOne(['channel' => $channel2, 'count' => 150]);

        $response = static::createClient()->request('GET', '/channels/top-performing', [
            'auth_bearer' => static::createClientToken(),
            'query' => [
                'campaignId' => $campaign1->getId(),
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $data = $response->toArray();

        // Should only return Campaign 1 channel
        $this->assertCount(1, $data['hydra:member']);
        $this->assertEquals('Campaign 1', $data['hydra:member'][0]['campaignName']);
    }

    public function testGetTopChannelsFilteredByChannelType(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        // Social media channel
        $channel1 = ChannelFactory::createOne([
            'name' => 'LinkedIn',
            'campaign' => $campaign,
            'typeValue' => 'social_media',
        ]);
        ClickFactory::createOne(['channel' => $channel1, 'count' => 150]);

        // Email channel
        $channel2 = ChannelFactory::createOne([
            'name' => 'Newsletter',
            'campaign' => $campaign,
            'typeValue' => 'email',
        ]);
        ClickFactory::createOne(['channel' => $channel2, 'count' => 200]);

        $response = static::createClient()->request('GET', '/channels/top-performing', [
            'auth_bearer' => static::createClientToken(),
            'query' => [
                'typeValue' => 'social_media',
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $data = $response->toArray();

        // Should only return social media channel
        $this->assertCount(1, $data['hydra:member']);
        $this->assertEquals('LinkedIn', $data['hydra:member'][0]['channelName']);
        $this->assertEquals('social_media', $data['hydra:member'][0]['typeValue']);
    }

    public function testGetTopChannelsWithDateFiltering(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        $channel = ChannelFactory::createOne(['campaign' => $campaign]);

        // Old clicks (outside date range)
        ClickFactory::createOne([
            'channel' => $channel,
            'clickedAt' => new \DateTimeImmutable('-60 days'),
            'count' => 500,
        ]);

        // Recent clicks (inside date range)
        ClickFactory::createOne([
            'channel' => $channel,
            'clickedAt' => new \DateTimeImmutable('-5 days'),
            'count' => 50,
        ]);

        $startDate = (new \DateTimeImmutable('-30 days'))->format(\DateTimeInterface::ATOM);
        $endDate = (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM);

        $response = static::createClient()->request('GET', '/channels/top-performing', [
            'auth_bearer' => static::createClientToken(),
            'query' => [
                'startDate' => $startDate,
                'endDate' => $endDate,
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $data = $response->toArray();

        // Should only count recent clicks
        $this->assertEquals(50, $data['hydra:member'][0]['totalClicks']);
    }

    public function testGetTopChannelsMultipleFilters(): void
    {
        $company1 = TenantCompanyFactory::createOne();
        $company2 = TenantCompanyFactory::createOne();

        $campaign1 = CampaignFactory::createOne(['company' => $company1]);
        $campaign2 = CampaignFactory::createOne(['company' => $company2]);

        // Company 1, social media
        $channel1 = ChannelFactory::createOne([
            'campaign' => $campaign1,
            'typeValue' => 'social_media',
        ]);
        ClickFactory::createOne(['channel' => $channel1, 'count' => 100]);

        // Company 1, email
        $channel2 = ChannelFactory::createOne([
            'campaign' => $campaign1,
            'typeValue' => 'email',
        ]);
        ClickFactory::createOne(['channel' => $channel2, 'count' => 150]);

        // Company 2, social media
        $channel3 = ChannelFactory::createOne([
            'campaign' => $campaign2,
            'typeValue' => 'social_media',
        ]);
        ClickFactory::createOne(['channel' => $channel3, 'count' => 200]);

        $response = static::createClient()->request('GET', '/channels/top-performing', [
            'auth_bearer' => static::createClientToken(),
            'query' => [
                'companyId' => $company1->getId(),
                'typeValue' => 'social_media',
                'limit' => 5,
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $data = $response->toArray();

        // Should only return Company 1 social media channel
        $this->assertCount(1, $data['hydra:member']);
        $this->assertEquals('social_media', $data['hydra:member'][0]['typeValue']);
        $this->assertEquals(100, $data['hydra:member'][0]['totalClicks']);
    }

    public function testGetTopChannelsEmptyResult(): void
    {
        $response = static::createClient()->request('GET', '/channels/top-performing', [
            'auth_bearer' => static::createClientToken(),
        ]);

        $this->assertResponseIsSuccessful();
        $data = $response->toArray();

        $this->assertArrayHasKey('hydra:member', $data);
        $this->assertEmpty($data['hydra:member']);
    }
}
