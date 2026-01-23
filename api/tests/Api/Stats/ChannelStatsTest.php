<?php

declare(strict_types=1);

namespace App\Tests\Api\Stats;

use App\Analytics\Infrastructure\DataFixtures\Factory\ClickFactory;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\CampaignFactory;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\ChannelFactory;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantCompanyFactory;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantUserFactory;
use App\Tests\ApiTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ChannelStatsTest extends ApiTestCase
{
    use Factories;
    use ResetDatabase;

    public function testGetChannelStats(): void
    {
        // Create test data
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne([
            'company' => $company,
            'name' => 'Black Friday 2024',
        ]);
        $channel = ChannelFactory::createOne([
            'campaign' => $campaign,
            'name' => 'LinkedIn Post',
            'bitlink' => 'bit.ly/test123',
            'targetUrl' => 'https://example.com/promo',
        ]);

        // Create clicks with different dates and countries
        ClickFactory::createMany(3, [
            'channel' => $channel,
            'count' => 10,
            'country' => 'FR',
            'clickedAt' => new \DateTimeImmutable('-5 days'),
        ]);

        ClickFactory::createMany(2, [
            'channel' => $channel,
            'count' => 15,
            'country' => 'US',
            'clickedAt' => new \DateTimeImmutable('-2 days'),
        ]);

        $user = TenantUserFactory::createOne(['company' => $company, 'roles' => ['OIDC_USER']]);
        $token = static::generateToken($user->_real());

        // Request channel stats
        $response = static::createClient()->request('GET', '/channel-stats/'.$channel->getId(), [
            'headers' => ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'],
        ]);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json; charset=utf-8');

        $data = $response->toArray();

        // Verify structure
        self::assertArrayHasKey('channelId', $data);
        self::assertArrayHasKey('channelName', $data);
        self::assertArrayHasKey('bitlink', $data);
        self::assertArrayHasKey('targetUrl', $data);
        self::assertArrayHasKey('campaignId', $data);
        self::assertArrayHasKey('campaignName', $data);
        self::assertArrayHasKey('totalClicks', $data);
        self::assertArrayHasKey('clicksLast7Days', $data);
        self::assertArrayHasKey('clicksLast30Days', $data);
        self::assertArrayHasKey('averageClicksPerDay', $data);
        self::assertArrayHasKey('clicksGrowthPercentage', $data);
        self::assertArrayHasKey('clicksByDay', $data);
        self::assertArrayHasKey('topCountries', $data);
        self::assertArrayHasKey('firstClickDate', $data);
        self::assertArrayHasKey('lastClickDate', $data);

        // Verify values
        self::assertSame($channel->getId(), $data['channelId']);
        self::assertSame('LinkedIn Post', $data['channelName']);
        self::assertSame('bit.ly/test123', $data['bitlink']);
        self::assertSame('https://example.com/promo', $data['targetUrl']);
        self::assertSame($campaign->getId(), $data['campaignId']);
        self::assertSame('Black Friday 2024', $data['campaignName']);
        self::assertSame(60, $data['totalClicks']); // (3 * 10) + (2 * 15)
        self::assertIsArray($data['clicksByDay']);
        self::assertIsArray($data['topCountries']);
    }

    public function testGetChannelStatsAsAnonymousFails(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);
        $channel = ChannelFactory::createOne(['campaign' => $campaign]);

        static::createClient()->request('GET', '/channel-stats/'.$channel->getId(), [
            'headers' => ['Accept' => 'application/json'],
        ]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testGetChannelStatsForNonExistentChannelFails(): void
    {
        $company = TenantCompanyFactory::createOne();
        $user = TenantUserFactory::createOne(['company' => $company, 'roles' => ['OIDC_USER']]);
        $token = static::generateToken($user->_real());

        static::createClient()->request('GET', '/channel-stats/9999', [
            'headers' => ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'],
        ]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testGetChannelStatsRespectsTenantIsolation(): void
    {
        // Company 1
        $company1 = TenantCompanyFactory::createOne();
        $campaign1 = CampaignFactory::createOne(['company' => $company1]);
        $channel1 = ChannelFactory::createOne(['campaign' => $campaign1]);
        $user1 = TenantUserFactory::new()->asClient()->create(['company' => $company1]);

        // Company 2
        $company2 = TenantCompanyFactory::createOne();
        $campaign2 = CampaignFactory::createOne(['company' => $company2]);
        $channel2 = ChannelFactory::createOne(['campaign' => $campaign2]);

        $token = static::generateToken($user1->_real());

        // User from company 1 cannot access channel from company 2
        static::createClient()->request('GET', '/channel-stats/'.$channel2->getId(), [
            'headers' => ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'],
        ]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testGetChannelStatsWithNoClicks(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);
        $channel = ChannelFactory::createOne([
            'campaign' => $campaign,
            'bitlink' => 'bit.ly/noclick',
        ]);
        $user = TenantUserFactory::createOne(['company' => $company, 'roles' => ['OIDC_USER']]);
        $token = static::generateToken($user->_real());

        $response = static::createClient()->request('GET', '/channel-stats/'.$channel->getId(), [
            'headers' => ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'],
        ]);

        self::assertResponseIsSuccessful();

        $data = $response->toArray();

        self::assertSame(0, $data['totalClicks']);
        self::assertSame(0, $data['clicksLast7Days']);
        self::assertSame(0, $data['clicksLast30Days']);
        self::assertSame(0.0, $data['averageClicksPerDay']);
        self::assertEmpty($data['clicksByDay']);
        self::assertEmpty($data['topCountries']);

        // firstClickDate and lastClickDate are null and omitted due to 'skip_null_values' => true
        self::assertArrayNotHasKey('firstClickDate', $data);
        self::assertArrayNotHasKey('lastClickDate', $data);
    }
}
