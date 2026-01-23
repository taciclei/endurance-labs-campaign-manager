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

final class CampaignStatsTest extends ApiTestCase
{
    use Factories;
    use ResetDatabase;

    public function testGetCampaignStats(): void
    {
        // Create test data
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);
        $channel1 = ChannelFactory::createOne([
            'campaign' => $campaign,
            'name' => 'LinkedIn Post',
            'bitlink' => 'bit.ly/test123',
        ]);
        $channel2 = ChannelFactory::createOne([
            'campaign' => $campaign,
            'name' => 'Email Campaign',
            'bitlink' => 'bit.ly/test456',
        ]);

        // Create clicks for channel 1
        ClickFactory::createMany(5, [
            'channel' => $channel1,
            'count' => 10,
            'country' => 'FR',
        ]);

        // Create clicks for channel 2
        ClickFactory::createMany(3, [
            'channel' => $channel2,
            'count' => 15,
            'country' => 'US',
        ]);

        $user = TenantUserFactory::createOne(['company' => $company, 'roles' => ['OIDC_USER']]);
        $token = static::generateToken($user->_real());

        // Request campaign stats
        $response = static::createClient()->request('GET', '/campaign-stats/'.$campaign->getId(), [
            'auth_bearer' => $token,
            'headers' => ['Accept' => 'application/json'],
        ]);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json; charset=utf-8');

        $data = $response->toArray();

        // Verify structure
        self::assertArrayHasKey('campaignId', $data);
        self::assertArrayHasKey('campaignName', $data);
        self::assertArrayHasKey('totalChannels', $data);
        self::assertArrayHasKey('totalClicks', $data);
        self::assertArrayHasKey('averageClicksPerChannel', $data);
        self::assertArrayHasKey('clicksLast7Days', $data);
        self::assertArrayHasKey('clicksLast30Days', $data);
        self::assertArrayHasKey('clicksByDay', $data);
        self::assertArrayHasKey('topCountries', $data);
        self::assertArrayHasKey('topChannels', $data);

        // Verify values
        self::assertSame($campaign->getId(), $data['campaignId']);
        self::assertSame(2, $data['totalChannels']);
        self::assertSame(95, $data['totalClicks']); // (5 * 10) + (3 * 15)
        self::assertIsArray($data['clicksByDay']);
        self::assertIsArray($data['topCountries']);
        self::assertIsArray($data['topChannels']);
    }

    public function testGetCampaignStatsAsAnonymousFails(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        static::createClient()->request('GET', '/campaign-stats/'.$campaign->getId(), [
            'headers' => ['Accept' => 'application/json'],
        ]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testGetCampaignStatsForNonExistentCampaignFails(): void
    {
        $company = TenantCompanyFactory::createOne();
        $user = TenantUserFactory::createOne(['company' => $company, 'roles' => ['OIDC_USER']]);
        $token = static::generateToken($user->_real());

        static::createClient()->request('GET', '/campaign-stats/9999', [
            'headers' => ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'],
        ]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testGetCampaignStatsRespectsTenantIsolation(): void
    {
        // Company 1
        $company1 = TenantCompanyFactory::createOne();
        $campaign1 = CampaignFactory::createOne(['company' => $company1]);
        $user1 = TenantUserFactory::new()->asClient()->create(['company' => $company1]);

        // Company 2
        $company2 = TenantCompanyFactory::createOne();
        $campaign2 = CampaignFactory::createOne(['company' => $company2]);

        $token = static::generateToken($user1->_real());

        // User from company 1 cannot access campaign from company 2
        static::createClient()->request('GET', '/campaign-stats/'.$campaign2->getId(), [
            'headers' => ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'],
        ]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testGetCampaignStatsWithNoChannels(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);
        $user = TenantUserFactory::createOne(['company' => $company, 'roles' => ['OIDC_USER']]);
        $token = static::generateToken($user->_real());

        $response = static::createClient()->request('GET', '/campaign-stats/'.$campaign->getId(), [
            'headers' => ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'],
        ]);

        self::assertResponseIsSuccessful();

        $data = $response->toArray();

        self::assertSame(0, $data['totalChannels']);
        self::assertSame(0, $data['totalClicks']);
        self::assertSame(0.0, $data['averageClicksPerChannel']);
        self::assertEmpty($data['topChannels']);
    }
}
