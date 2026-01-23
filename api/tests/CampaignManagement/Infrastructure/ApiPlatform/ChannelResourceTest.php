<?php

declare(strict_types=1);

namespace App\Tests\CampaignManagement\Infrastructure\ApiPlatform;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\CampaignFactory;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\ChannelFactory;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantCompanyFactory;
use App\Tests\ApiTestTrait;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Integration tests for Channel API Platform Resource.
 *
 * Tests CRUD operations on /admin/channels endpoints.
 */
final class ChannelResourceTest extends ApiTestCase
{
    use ApiTestTrait;
    use ResetDatabase;
    use Factories;

    public function testGetCollectionReturnsChannels(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company->_real()]);
        ChannelFactory::createMany(5, ['campaign' => $campaign->_real()]);

        // Act
        $response = static::createClient()->request('GET', '/admin/channels.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/ld+json; charset=utf-8');
        self::assertJsonContains([
            '@context' => '/contexts/Channel',
            '@type' => 'hydra:Collection',
            'hydra:totalItems' => 5,
        ]);
        self::assertCount(5, $response->toArray()['hydra:member']);
    }

    public function testGetChannelReturnsChannelDetails(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company->_real()]);
        $channel = ChannelFactory::createOne([
            'name' => 'LinkedIn Campaign',
            'targetUrl' => 'https://example.com/landing',
            'bitlink' => 'bit.ly/abc123',
            'campaign' => $campaign->_real(),
        ]);

        // Act
        $response = static::createClient()->request('GET', '/admin/channels/' . $channel->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            '@type' => 'Channel',
            'name' => 'LinkedIn Campaign',
            'targetUrl' => 'https://example.com/landing',
            'bitlink' => 'bit.ly/abc123',
        ]);
    }

    public function testCreateChannelCreatesNewChannel(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company->_real()]);

        // Act
        $response = static::createClient()->request('POST', '/admin/channels.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'json' => [
                'name' => 'Twitter Campaign',
                'type' => 'social_media',
                'targetUrl' => 'https://example.com/twitter',
                'campaign' => '/admin/campaigns/' . $campaign->getId(),
            ],
        ]);

        // Assert
        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            '@type' => 'Channel',
            'name' => 'Twitter Campaign',
            'targetUrl' => 'https://example.com/twitter',
        ]);
        self::assertMatchesRegularExpression('~^/admin/channels/\d+$~', $response->toArray()['@id']);
    }

    public function testUpdateChannelUpdatesExistingChannel(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company->_real()]);
        $channel = ChannelFactory::createOne([
            'name' => 'Old Channel Name',
            'campaign' => $campaign->_real(),
        ]);

        // Act
        $response = static::createClient()->request('PUT', '/admin/channels/' . $channel->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'json' => [
                'name' => 'Updated Channel Name',
                'type' => 'email', // Required for PUT (full replacement)
                'description' => 'Updated description',
                'targetUrl' => $channel->getTargetUrl(), // Required for PUT (full replacement)
                'campaign' => '/admin/campaigns/' . $campaign->getId(), // Required for PUT (full replacement)
            ],
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            '@type' => 'Channel',
            'name' => 'Updated Channel Name',
            'description' => 'Updated description',
        ]);
    }

    public function testPatchChannelPartiallyUpdatesChannel(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company->_real()]);
        $channel = ChannelFactory::createOne([
            'name' => 'Channel Name',
            'bitlink' => 'bit.ly/old123',
            'campaign' => $campaign->_real(),
        ]);

        // Act
        $response = static::createClient()->request('PATCH', '/admin/channels/' . $channel->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => [
                'bitlink' => 'bit.ly/new456',
            ],
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            '@type' => 'Channel',
            'name' => 'Channel Name', // Unchanged
            'bitlink' => 'bit.ly/new456', // Changed
        ]);
    }

    public function testDeleteChannelRemovesChannel(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company->_real()]);
        $channel = ChannelFactory::createOne(['campaign' => $campaign->_real()]);

        // Act
        static::createClient()->request('DELETE', '/admin/channels/' . $channel->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseStatusCodeSame(204);

        // Verify deletion
        static::createClient()->request('GET', '/admin/channels/' . $channel->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);
        self::assertResponseStatusCodeSame(404);
    }

    public function testSearchFilterByName(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company->_real()]);
        ChannelFactory::createOne(['name' => 'LinkedIn Post', 'campaign' => $campaign->_real()]);
        ChannelFactory::createOne(['name' => 'Twitter Post', 'campaign' => $campaign->_real()]);
        ChannelFactory::createOne(['name' => 'LinkedIn Sponsored', 'campaign' => $campaign->_real()]);

        // Act
        $response = static::createClient()->request('GET', '/admin/channels.jsonld?name=LinkedIn', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            'hydra:totalItems' => 2,
        ]);
    }

    public function testFilterByCampaign(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $campaign1 = CampaignFactory::createOne(['company' => $company->_real()]);
        $campaign2 = CampaignFactory::createOne(['company' => $company->_real()]);

        ChannelFactory::createMany(3, ['campaign' => $campaign1->_real()]);
        ChannelFactory::createMany(2, ['campaign' => $campaign2->_real()]);

        // Act
        $response = static::createClient()->request('GET', '/admin/channels.jsonld?campaign=/admin/campaigns/' . $campaign1->getId(), [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            'hydra:totalItems' => 3,
        ]);
    }

    public function testOrderByName(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company->_real()]);
        ChannelFactory::createOne(['name' => 'Zebra Channel', 'campaign' => $campaign->_real()]);
        ChannelFactory::createOne(['name' => 'Alpha Channel', 'campaign' => $campaign->_real()]);
        ChannelFactory::createOne(['name' => 'Beta Channel', 'campaign' => $campaign->_real()]);

        // Act
        $response = static::createClient()->request('GET', '/admin/channels.jsonld?order[name]=asc', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        $members = $response->toArray()['hydra:member'];
        self::assertEquals('Alpha Channel', $members[0]['name']);
        self::assertEquals('Beta Channel', $members[1]['name']);
        self::assertEquals('Zebra Channel', $members[2]['name']);
    }

    public function testPaginationWorks(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company->_real()]);
        ChannelFactory::createMany(25, ['campaign' => $campaign->_real()]);

        // Act
        $response = static::createClient()->request('GET', '/admin/channels.jsonld?itemsPerPage=10', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            'hydra:totalItems' => 25,
        ]);
        self::assertCount(10, $response->toArray()['hydra:member']);
    }

    public function testChannelIncludesCampaign(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company->_real()]);
        $channel = ChannelFactory::createOne(['campaign' => $campaign->_real()]);

        // Act
        $response = static::createClient()->request('GET', '/admin/channels/' . $channel->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertArrayHasKey('campaign', $response->toArray());
    }

    public function testAnonymousCannotAccessChannels(): void
    {
        // Act
        static::createClient()->request('GET', '/admin/channels.jsonld');

        // Assert
        self::assertResponseStatusCodeSame(401);
    }

    public function testRegularUserCannotAccessAdminChannels(): void
    {
        // Act
        static::createClient()->request('GET', '/admin/channels.jsonld', [
            'auth_bearer' => static::createClientToken(),
        ]);

        // Assert
        self::assertResponseStatusCodeSame(403);
    }
}
