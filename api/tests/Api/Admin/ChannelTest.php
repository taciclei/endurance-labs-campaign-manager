<?php

declare(strict_types=1);

namespace App\Tests\Api\Admin;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\CampaignFactory;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\ChannelFactory;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantCompanyFactory;
use Zenstruck\Foundry\Test\Factories;
use App\Tests\ApiTestTrait;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ChannelTest extends ApiTestCase
{
    use Factories;
    use ApiTestTrait;
    use ResetDatabase;

    public function testGetCollectionAsAnonymousFails(): void
    {
        $response = static::createClient()->request('GET', '/admin/channels');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testGetCollectionAsAdminSucceeds(): void
    {
        // Create test channels
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);
        ChannelFactory::createMany(4, ['campaign' => $campaign]);

        $response = static::createClient()->request('GET', '/admin/channels', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/ld+json; charset=utf-8');
        $this->assertJsonContains([
            '@context' => '/contexts/Channel',
            '@type' => 'hydra:Collection',
        ]);
        $this->assertCount(4, $response->toArray()['hydra:member']);
    }

    public function testGetItemAsAdminSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);
        $channel = ChannelFactory::createOne([
            'name' => 'LinkedIn Campaign',
            'targetUrl' => 'https://example.com/target',
            'bitlink' => 'bit.ly/test123',
            'campaign' => $campaign,
        ]);

        $response = static::createClient()->request('GET', '/admin/channels/'.$channel->getId(), [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertJsonContains([
            '@type' => 'Channel',
            'name' => 'LinkedIn Campaign',
            'bitlink' => 'bit.ly/test123',
        ]);
    }

    public function testCreateAsAdminSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        $response = static::createClient()->request('POST', '/admin/channels', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
                'Content-Type' => 'application/ld+json',
            ],
            'json' => [
                'name' => 'New Channel',
                'targetUrl' => 'https://example.com/landing-page',
                'description' => 'Channel description',
                'campaign' => '/admin/campaigns/'.$campaign->getId(),
            ],
        ]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertJsonContains([
            '@type' => 'Channel',
            'name' => 'New Channel',
            'targetUrl' => 'https://example.com/landing-page',
        ]);
    }

    public function testUpdateAsAdminSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);
        $channel = ChannelFactory::createOne([
            'name' => 'Original Name',
            'targetUrl' => 'https://example.com/original',
            'campaign' => $campaign,
        ]);

        $response = static::createClient()->request('PUT', '/admin/channels/'.$channel->getId(), [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [

                'Content-Type' => 'application/ld+json',
            ],
            'json' => [
                'name' => 'Updated Name',
                'targetUrl' => 'https://example.com/updated',
                'type' => $channel->getType()->getValue(), // Include type for PUT
                'campaign' => '/admin/campaigns/'.$campaign->getId(),
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertJsonContains([
            '@type' => 'Channel',
            'name' => 'Updated Name',
            'targetUrl' => 'https://example.com/updated',
        ]);
    }

    public function testDeleteAsAdminSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);
        $channel = ChannelFactory::createOne(['campaign' => $campaign]);

        static::createClient()->request('DELETE', '/admin/channels/'.$channel->getId(), [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
            ],
        ]);

        $this->assertResponseStatusCodeSame(204);
    }

    public function testCreateWithInvalidUrlFails(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        $response = static::createClient()->request('POST', '/admin/channels', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
                'Content-Type' => 'application/ld+json',
            ],
            'json' => [
                'name' => 'Channel',
                'targetUrl' => 'invalid-url', // Invalid URL
                'campaign' => '/admin/campaigns/'.$campaign->getId(),
            ],
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains([
            '@type' => 'ConstraintViolation',
        ]);
    }

    public function testFilterByCampaign(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign1 = CampaignFactory::createOne(['company' => $company]);
        $campaign2 = CampaignFactory::createOne(['company' => $company]);

        ChannelFactory::createMany(3, ['campaign' => $campaign1]);
        ChannelFactory::createMany(2, ['campaign' => $campaign2]);

        $response = static::createClient()->request('GET', '/admin/channels?campaign='.$campaign1->getId(), [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertCount(3, $response->toArray()['hydra:member']);
    }

    public function testChannelIncludesTotalClicks(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);
        $channel = ChannelFactory::createOne(['campaign' => $campaign]);

        $response = static::createClient()->request('GET', '/admin/channels/'.$channel->getId(), [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $data = $response->toArray();
        $this->assertArrayHasKey('totalClicks', $data);
        $this->assertIsInt($data['totalClicks']);
    }

    public function testSearchByName(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        ChannelFactory::createOne(['name' => 'LinkedIn Campaign', 'campaign' => $campaign]);
        ChannelFactory::createOne(['name' => 'Twitter Campaign', 'campaign' => $campaign]);
        ChannelFactory::createOne(['name' => 'Email Newsletter', 'campaign' => $campaign]);

        $response = static::createClient()->request('GET', '/admin/channels?name=LinkedIn', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $members = $response->toArray()['hydra:member'];
        $this->assertCount(1, $members);
        $this->assertStringContainsString('LinkedIn', $members[0]['name']);
    }

    public function testOrderByName(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        ChannelFactory::createOne(['name' => 'Z Channel', 'campaign' => $campaign]);
        ChannelFactory::createOne(['name' => 'A Channel', 'campaign' => $campaign]);
        ChannelFactory::createOne(['name' => 'M Channel', 'campaign' => $campaign]);

        $response = static::createClient()->request('GET', '/admin/channels?order[name]=asc', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $members = $response->toArray()['hydra:member'];
        $this->assertSame('A Channel', $members[0]['name']);
        $this->assertSame('M Channel', $members[1]['name']);
        $this->assertSame('Z Channel', $members[2]['name']);
    }

}
