<?php

declare(strict_types=1);

namespace App\Tests\CampaignManagement\Infrastructure\ApiPlatform;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\CampaignManagement\Domain\Model\ValueObject\CampaignStatus;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\CampaignFactory;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantCompanyFactory;
use App\Tests\ApiTestTrait;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Integration tests for Campaign API Platform Resource.
 *
 * Tests CRUD operations on /admin/campaigns endpoints.
 */
final class CampaignResourceTest extends ApiTestCase
{
    use ApiTestTrait;
    use ResetDatabase;
    use Factories;

    public function testGetCollectionReturnsCampaigns(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        CampaignFactory::createMany(5, ['company' => $company->_real()]);

        // Act
        $response = static::createClient()->request('GET', '/admin/campaigns.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/ld+json; charset=utf-8');
        self::assertJsonContains([
            '@context' => '/contexts/Campaign',
            '@type' => 'hydra:Collection',
            'hydra:totalItems' => 5,
        ]);
        self::assertCount(5, $response->toArray()['hydra:member']);
    }

    public function testGetCampaignReturnsCampaignDetails(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne([
            'name' => 'Black Friday 2024',
            'description' => 'Annual Black Friday sale campaign',
            'status' => CampaignStatus::active(),
            'company' => $company->_real(),
        ]);

        // Act
        $response = static::createClient()->request('GET', '/admin/campaigns/' . $campaign->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            '@type' => 'Campaign',
            'name' => 'Black Friday 2024',
            'description' => 'Annual Black Friday sale campaign',
            'status' => 'active',
        ]);
    }

    public function testCreateCampaignCreatesNewCampaign(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $startDate = new \DateTimeImmutable('2024-01-01');
        $endDate = new \DateTimeImmutable('2024-12-31');

        // Act
        $response = static::createClient()->request('POST', '/admin/campaigns.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'json' => [
                'name' => 'Spring Campaign 2024',
                'description' => 'Our spring marketing campaign',
                'status' => 'active',
                'startDate' => $startDate->format('Y-m-d'),
                'endDate' => $endDate->format('Y-m-d'),
                'company' => '/admin/companies/' . $company->getId(),
            ],
        ]);

        // Assert
        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            '@type' => 'Campaign',
            'name' => 'Spring Campaign 2024',
            'description' => 'Our spring marketing campaign',
            'status' => 'active',
        ]);
        self::assertMatchesRegularExpression('~^/admin/campaigns/\d+$~', $response->toArray()['@id']);
    }

    public function testCreateCampaignValidatesRequiredFields(): void
    {
        // Act
        $response = static::createClient()->request('POST', '/admin/campaigns.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'json' => [
                // Missing required 'name' and 'company'
                'status' => 'active',
            ],
        ]);

        // Assert
        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'status' => 422,
            'violations' => [],
        ]);
        // Ensure there's at least one violation
        $responseData = $response->toArray(false);
        self::assertArrayHasKey('violations', $responseData);
        self::assertNotEmpty($responseData['violations']);
    }

    public function testUpdateCampaignUpdatesExistingCampaign(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne([
            'name' => 'Old Campaign Name',
            'status' => CampaignStatus::active(),
            'company' => $company->_real(),
        ]);

        // Act
        $response = static::createClient()->request('PUT', '/admin/campaigns/' . $campaign->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'json' => [
                'name' => 'Updated Campaign Name',
                'description' => 'Updated description',
                'status' => 'paused',
                'company' => '/admin/companies/' . $company->getId(), // Required for PUT (full replacement)
            ],
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            '@type' => 'Campaign',
            'name' => 'Updated Campaign Name',
            'description' => 'Updated description',
            'status' => 'paused',
        ]);
    }

    public function testPatchCampaignPartiallyUpdatesCampaign(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne([
            'name' => 'Campaign Name',
            'status' => CampaignStatus::active(),
            'company' => $company->_real(),
        ]);

        // Act
        $response = static::createClient()->request('PATCH', '/admin/campaigns/' . $campaign->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => [
                'status' => 'completed',
            ],
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            '@type' => 'Campaign',
            'name' => 'Campaign Name', // Unchanged
            'status' => 'completed', // Changed
        ]);
    }

    public function testDeleteCampaignRemovesCampaign(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company->_real()]);

        // Act
        static::createClient()->request('DELETE', '/admin/campaigns/' . $campaign->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseStatusCodeSame(204);

        // Verify deletion
        static::createClient()->request('GET', '/admin/campaigns/' . $campaign->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);
        self::assertResponseStatusCodeSame(404);
    }

    public function testSearchFilterByName(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        CampaignFactory::createOne(['name' => 'Alpha Campaign', 'company' => $company->_real()]);
        CampaignFactory::createOne(['name' => 'Beta Campaign', 'company' => $company->_real()]);
        CampaignFactory::createOne(['name' => 'Alpha Bravo Campaign', 'company' => $company->_real()]);

        // Act
        $response = static::createClient()->request('GET', '/admin/campaigns.jsonld?name=Alpha', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            'hydra:totalItems' => 2,
        ]);
    }

    public function testSearchFilterByStatus(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        CampaignFactory::createMany(3, ['status' => CampaignStatus::active(), 'company' => $company->_real()]);
        CampaignFactory::createMany(2, ['status' => CampaignStatus::paused(), 'company' => $company->_real()]);

        // Act
        $response = static::createClient()->request('GET', '/admin/campaigns.jsonld?status=active', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            'hydra:totalItems' => 3,
        ]);
    }

    public function testFilterByCompany(): void
    {
        // Arrange
        $company1 = TenantCompanyFactory::createOne();
        $company2 = TenantCompanyFactory::createOne();

        CampaignFactory::createMany(3, ['company' => $company1->_real()]);
        CampaignFactory::createMany(2, ['company' => $company2->_real()]);

        // Act
        $response = static::createClient()->request('GET', '/admin/campaigns.jsonld?company=/admin/companies/' . $company1->getId(), [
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
        CampaignFactory::createOne(['name' => 'Zebra Campaign', 'company' => $company->_real()]);
        CampaignFactory::createOne(['name' => 'Alpha Campaign', 'company' => $company->_real()]);
        CampaignFactory::createOne(['name' => 'Beta Campaign', 'company' => $company->_real()]);

        // Act
        $response = static::createClient()->request('GET', '/admin/campaigns.jsonld?order[name]=asc', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        $members = $response->toArray()['hydra:member'];
        self::assertEquals('Alpha Campaign', $members[0]['name']);
        self::assertEquals('Beta Campaign', $members[1]['name']);
        self::assertEquals('Zebra Campaign', $members[2]['name']);
    }

    public function testPaginationWorks(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        CampaignFactory::createMany(25, ['company' => $company->_real()]);

        // Act
        $response = static::createClient()->request('GET', '/admin/campaigns.jsonld?itemsPerPage=10', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            'hydra:totalItems' => 25,
        ]);
        self::assertCount(10, $response->toArray()['hydra:member']);
    }

    public function testCampaignIncludesChannels(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company->_real()]);

        // Act
        $response = static::createClient()->request('GET', '/admin/campaigns/' . $campaign->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertArrayHasKey('channels', $response->toArray());
    }

    public function testAnonymousCannotAccessCampaigns(): void
    {
        // Act
        static::createClient()->request('GET', '/admin/campaigns.jsonld');

        // Assert
        self::assertResponseStatusCodeSame(401);
    }

    public function testRegularUserCannotAccessAdminCampaigns(): void
    {
        // Act
        static::createClient()->request('GET', '/admin/campaigns.jsonld', [
            'auth_bearer' => static::createClientToken(),
        ]);

        // Assert
        self::assertResponseStatusCodeSame(403);
    }
}
