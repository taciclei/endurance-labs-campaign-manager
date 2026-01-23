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

final class DashboardStatsTest extends ApiTestCase
{
    use Factories;
    use ResetDatabase;

    public function testGetDashboardStats(): void
    {
        // Create test data for one company
        $company = TenantCompanyFactory::createOne();

        // Create 2 campaigns (1 active, 1 paused)
        $activeCampaign = CampaignFactory::createOne([
            'company' => $company,
            'status' => 'active',
        ]);
        $pausedCampaign = CampaignFactory::createOne([
            'company' => $company,
            'status' => 'paused',
        ]);

        // Create channels
        $channel1 = ChannelFactory::createOne([
            'campaign' => $activeCampaign,
            'bitlink' => 'bit.ly/active1',
        ]);
        $channel2 = ChannelFactory::createOne([
            'campaign' => $pausedCampaign,
            'bitlink' => 'bit.ly/paused1',
        ]);

        // Create clicks
        ClickFactory::createMany(5, [
            'channel' => $channel1,
            'count' => 10,
            'country' => 'FR',
        ]);
        ClickFactory::createMany(3, [
            'channel' => $channel2,
            'count' => 15,
            'country' => 'US',
        ]);

        $user = TenantUserFactory::createOne(['company' => $company, 'roles' => ['OIDC_USER']]);
        $token = static::generateToken($user->_real());

        // Request dashboard stats
        $response = static::createClient()->request('GET', '/dashboard/stats', [
            'headers' => ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'],
        ]);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json; charset=utf-8');

        $data = $response->toArray();

        // Verify structure
        self::assertArrayHasKey('id', $data);
        self::assertArrayHasKey('totalCampaigns', $data);
        self::assertArrayHasKey('activeCampaigns', $data);
        self::assertArrayHasKey('totalChannels', $data);
        self::assertArrayHasKey('totalClicks', $data);
        self::assertArrayHasKey('totalCompanies', $data);
        self::assertArrayHasKey('clicksLast7Days', $data);
        self::assertArrayHasKey('clicksLast30Days', $data);
        self::assertArrayHasKey('clicksGrowthPercentage', $data);
        self::assertArrayHasKey('clicksByDay', $data);
        self::assertArrayHasKey('topCountries', $data);
        self::assertArrayHasKey('topCampaigns', $data);
        self::assertArrayHasKey('topChannels', $data);

        // Verify values
        self::assertSame('dashboard', $data['id']);
        self::assertSame(2, $data['totalCampaigns']);
        self::assertSame(1, $data['activeCampaigns']);
        self::assertSame(2, $data['totalChannels']);
        self::assertSame(95, $data['totalClicks']); // (5 * 10) + (3 * 15)
        self::assertIsArray($data['clicksByDay']);
        self::assertIsArray($data['topCountries']);
        self::assertIsArray($data['topCampaigns']);
        self::assertIsArray($data['topChannels']);
    }

    public function testGetDashboardStatsAsAnonymousFails(): void
    {
        static::createClient()->request('GET', '/dashboard/stats', [
            'headers' => ['Accept' => 'application/json'],
        ]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testGetDashboardStatsRespectsTenantIsolation(): void
    {
        // Company 1
        $company1 = TenantCompanyFactory::createOne();
        $campaign1 = CampaignFactory::createOne(['company' => $company1]);
        $channel1 = ChannelFactory::createOne(['campaign' => $campaign1]);
        ClickFactory::createMany(5, ['channel' => $channel1, 'count' => 10]);
        $user1 = TenantUserFactory::new()->asClient()->create(['company' => $company1]);

        // Company 2
        $company2 = TenantCompanyFactory::createOne();
        $campaign2 = CampaignFactory::createOne(['company' => $company2]);
        $channel2 = ChannelFactory::createOne(['campaign' => $campaign2]);
        ClickFactory::createMany(3, ['channel' => $channel2, 'count' => 20]);

        $token = static::generateToken($user1->_real());

        // Request dashboard stats for user from company 1
        $response = static::createClient()->request('GET', '/dashboard/stats', [
            'headers' => ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'],
        ]);

        self::assertResponseIsSuccessful();

        $data = $response->toArray();

        // Should only see data from company 1
        self::assertSame(1, $data['totalCampaigns']);
        self::assertSame(1, $data['totalChannels']);
        self::assertSame(50, $data['totalClicks']); // Only clicks from company 1
    }

    public function testGetDashboardStatsWithNoData(): void
    {
        $company = TenantCompanyFactory::createOne();
        $user = TenantUserFactory::createOne(['company' => $company, 'roles' => ['OIDC_USER']]);
        $token = static::generateToken($user->_real());

        $response = static::createClient()->request('GET', '/dashboard/stats', [
            'headers' => ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'],
        ]);

        self::assertResponseIsSuccessful();

        $data = $response->toArray();

        self::assertSame(0, $data['totalCampaigns']);
        self::assertSame(0, $data['activeCampaigns']);
        self::assertSame(0, $data['totalChannels']);
        self::assertSame(0, $data['totalClicks']);
        self::assertEmpty($data['topCampaigns']);
        self::assertEmpty($data['topChannels']);
    }

    public function testSuperAdminSeeAllCompanies(): void
    {
        // Create multiple companies
        $company1 = TenantCompanyFactory::createOne();
        CampaignFactory::createOne(['company' => $company1]);

        $company2 = TenantCompanyFactory::createOne();
        CampaignFactory::createOne(['company' => $company2]);

        // Create super admin (no company)
        $superAdmin = TenantUserFactory::new()->asSuperAdmin()->create();
        $token = static::generateToken($superAdmin->_real());

        $response = static::createClient()->request('GET', '/dashboard/stats', [
            'headers' => ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'],
        ]);

        self::assertResponseIsSuccessful();

        $data = $response->toArray();

        // Super admin should see data from all companies
        self::assertSame(2, $data['totalCampaigns']);
        self::assertSame(2, $data['totalCompanies']);
    }
}
