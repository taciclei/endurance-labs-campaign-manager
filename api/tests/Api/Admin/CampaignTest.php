<?php

declare(strict_types=1);

namespace App\Tests\Api\Admin;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\CampaignFactory;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantCompanyFactory;
use App\Tests\ApiTestTrait;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class CampaignTest extends ApiTestCase
{
    use ApiTestTrait;
    use Factories;
    use ResetDatabase;

    public function testGetCollectionAsAnonymousFails(): void
    {
        $response = static::createClient()->request('GET', '/admin/campaigns');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testGetCollectionAsAdminSucceeds(): void
    {
        // Create test campaigns
        $company = TenantCompanyFactory::createOne();
        CampaignFactory::createMany(3, ['company' => $company]);

        $response = static::createClient()->request('GET', '/admin/campaigns', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/ld+json; charset=utf-8');
        $this->assertJsonContains([
            '@context' => '/contexts/Campaign',
            '@type' => 'hydra:Collection',
        ]);
        $this->assertCount(3, $response->toArray()['hydra:member']);
    }

    public function testGetItemAsAdminSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne(['name' => 'Test Company']);
        $campaign = CampaignFactory::createOne([
            'name' => 'Test Campaign',
            'status' => 'active',
            'company' => $company,
        ]);

        $response = static::createClient()->request('GET', '/admin/campaigns/'.$campaign->getId(), [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertJsonContains([
            '@type' => 'Campaign',
            'name' => 'Test Campaign',
            'status' => 'active',
        ]);
    }

    public function testCreateAsAdminSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne();

        $response = static::createClient()->request('POST', '/admin/campaigns', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
                'Content-Type' => 'application/ld+json',
            ],
            'json' => [
                'name' => 'New Campaign',
                'description' => 'Campaign description',
                'status' => 'active',
                'company' => '/companies/'.$company->getId(),
            ],
        ]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertJsonContains([
            '@type' => 'Campaign',
            'name' => 'New Campaign',
            'status' => 'active',
        ]);
    }

    public function testUpdateAsAdminSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne([
            'name' => 'Original Name',
            'status' => 'active',
            'company' => $company,
        ]);

        $response = static::createClient()->request('PUT', '/admin/campaigns/'.$campaign->getId(), [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [

                'Content-Type' => 'application/ld+json',
            ],
            'json' => [
                'name' => 'Updated Name',
                'status' => 'paused',
                'company' => '/companies/'.$company->getId(),
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertJsonContains([
            '@type' => 'Campaign',
            'name' => 'Updated Name',
            'status' => 'paused',
        ]);
    }

    public function testPatchAsAdminSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne([
            'name' => 'Original Name',
            'status' => 'active',
            'company' => $company,
        ]);

        $response = static::createClient()->request('PATCH', '/admin/campaigns/'.$campaign->getId(), [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => [
                'status' => 'completed',
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertJsonContains([
            '@type' => 'Campaign',
            'name' => 'Original Name', // unchanged
            'status' => 'completed', // updated
        ]);
    }

    public function testDeleteAsAdminSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        static::createClient()->request('DELETE', '/admin/campaigns/'.$campaign->getId(), [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
            ],
        ]);

        $this->assertResponseStatusCodeSame(204);
    }

    public function testCreateWithInvalidStatusFails(): void
    {
        $company = TenantCompanyFactory::createOne();

        $response = static::createClient()->request('POST', '/admin/campaigns', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
                'Content-Type' => 'application/ld+json',
            ],
            'json' => [
                'name' => 'Campaign',
                'status' => 'invalid_status', // Invalid
                'company' => '/companies/'.$company->getId(),
            ],
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains([
            '@type' => 'ConstraintViolation',
        ]);
    }

    public function testFilterByStatus(): void
    {
        $company = TenantCompanyFactory::createOne();
        CampaignFactory::createMany(2, ['status' => 'active', 'company' => $company]);
        CampaignFactory::createMany(1, ['status' => 'paused', 'company' => $company]);

        $response = static::createClient()->request('GET', '/admin/campaigns?status=active', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertCount(2, $response->toArray()['hydra:member']);
    }

    public function testFilterByCompany(): void
    {
        $company1 = TenantCompanyFactory::createOne();
        $company2 = TenantCompanyFactory::createOne();

        CampaignFactory::createMany(3, ['company' => $company1]);
        CampaignFactory::createMany(2, ['company' => $company2]);

        $response = static::createClient()->request('GET', '/admin/campaigns?company='.$company1->getId(), [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertCount(3, $response->toArray()['hydra:member']);
    }

    public function testCampaignIncludesTotalChannelsAndClicks(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        $response = static::createClient()->request('GET', '/admin/campaigns/'.$campaign->getId(), [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $data = $response->toArray();
        $this->assertArrayHasKey('totalChannels', $data);
        $this->assertArrayHasKey('totalClicks', $data);
        $this->assertIsInt($data['totalChannels']);
        $this->assertIsInt($data['totalClicks']);
    }

}
