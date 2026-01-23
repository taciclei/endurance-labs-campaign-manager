<?php

declare(strict_types=1);

namespace App\Tests\Tenant\Infrastructure\ApiPlatform;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantCompanyFactory;
use App\Tests\ApiTestTrait;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Integration tests for Company API Platform Resource.
 *
 * Tests CRUD operations on /admin/companies endpoints.
 */
final class CompanyResourceTest extends ApiTestCase
{
    use ApiTestTrait;
    use ResetDatabase;
    use Factories;

    public function testGetCollectionReturnsCompanies(): void
    {
        // Arrange
        TenantCompanyFactory::createMany(5);

        // Act
        $response = static::createClient()->request('GET', '/admin/companies.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Debug
        dump($response->getStatusCode());
        dump(substr($response->getContent(false), 0, 200));

        // Assert
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/ld+json; charset=utf-8');
        self::assertJsonContains([
            '@context' => '/contexts/Company',
            '@type' => 'hydra:Collection',
            'hydra:totalItems' => 5,
        ]);
        self::assertCount(5, $response->toArray()['hydra:member']);
    }

    public function testGetCompanyReturnsCompanyDetails(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne([
            'name' => 'Acme Corporation',
            'city' => 'Paris',
        ]);

        // Act
        $response = static::createClient()->request('GET', '/admin/companies/' . $company->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            '@type' => 'Company',
            'name' => 'Acme Corporation',
            'city' => 'Paris',
        ]);
    }

    public function testCreateCompanyCreatesNewCompany(): void
    {
        // Act
        $response = static::createClient()->request('POST', '/admin/companies.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'json' => [
                'name' => 'Test Company',
                'phone' => '+33 1 23 45 67 89',
                'address' => '123 Main Street',
                'city' => 'Lyon',
                'postalCode' => '69001',
                'country' => 'FR',
                'active' => true,
            ],
        ]);

        // Assert
        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            '@type' => 'Company',
            'name' => 'Test Company',
            'city' => 'Lyon',
            'active' => true,
        ]);
        self::assertMatchesRegularExpression('~^/admin/companies/\d+$~', $response->toArray()['@id']);
    }

    public function testCreateCompanyValidatesRequiredFields(): void
    {
        // Act
        static::createClient()->request('POST', '/admin/companies.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'json' => [
                // Missing required 'name' field
                'city' => 'Paris',
            ],
        ]);

        // Assert
        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            '@type' => 'ConstraintViolation',
            'status' => 422,
        ]);
    }

    public function testUpdateCompanyUpdatesExistingCompany(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne(['name' => 'Old Name']);

        // Act
        static::createClient()->request('PUT', '/admin/companies/' . $company->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'json' => [
                'name' => 'New Name',
                'city' => 'Marseille',
            ],
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            '@type' => 'Company',
            'name' => 'New Name',
            'city' => 'Marseille',
        ]);
    }

    public function testPatchCompanyPartiallyUpdatesCompany(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne([
            'name' => 'Original Name',
            'city' => 'Paris',
        ]);

        // Act
        static::createClient()->request('PATCH', '/admin/companies/' . $company->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => [
                'city' => 'Bordeaux', // Only update city
            ],
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            'name' => 'Original Name', // Name unchanged
            'city' => 'Bordeaux', // City updated
        ]);
    }

    public function testDeleteCompanyRemovesCompany(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $companyId = $company->getId();

        // Act
        static::createClient()->request('DELETE', '/admin/companies/' . $companyId . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseStatusCodeSame(204);

        // Verify company no longer exists
        static::createClient()->request('GET', '/admin/companies/' . $companyId . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);
        self::assertResponseStatusCodeSame(404);
    }

    public function testSearchFilterByName(): void
    {
        // Arrange
        TenantCompanyFactory::createOne(['name' => 'Acme Corporation']);
        TenantCompanyFactory::createOne(['name' => 'Globex Industries']);
        TenantCompanyFactory::createOne(['name' => 'Initech LLC']);

        // Act - Search for "Corp" (case-sensitive partial match)
        $response = static::createClient()->request('GET', '/admin/companies.jsonld?name=Corp', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['hydra:totalItems' => 1]);
        self::assertJsonContains([
            'hydra:member' => [
                ['name' => 'Acme Corporation'],
            ],
        ]);
    }

    public function testSearchFilterByCity(): void
    {
        // Arrange
        TenantCompanyFactory::createOne(['name' => 'Company A', 'city' => 'Paris']);
        TenantCompanyFactory::createOne(['name' => 'Company B', 'city' => 'Lyon']);
        TenantCompanyFactory::createOne(['name' => 'Company C', 'city' => 'Paris']);

        // Act
        $response = static::createClient()->request('GET', '/admin/companies.jsonld?city=Paris', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['hydra:totalItems' => 2]);
    }

    public function testOrderByName(): void
    {
        // Arrange
        TenantCompanyFactory::createOne(['name' => 'Zebra Corp']);
        TenantCompanyFactory::createOne(['name' => 'Alpha Inc']);
        TenantCompanyFactory::createOne(['name' => 'Beta LLC']);

        // Act - Order by name ascending
        $response = static::createClient()->request('GET', '/admin/companies.jsonld?order[name]=asc', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        $members = $response->toArray()['hydra:member'];
        self::assertSame('Alpha Inc', $members[0]['name']);
        self::assertSame('Beta LLC', $members[1]['name']);
        self::assertSame('Zebra Corp', $members[2]['name']);
    }

    public function testPaginationWorks(): void
    {
        // Arrange
        TenantCompanyFactory::createMany(15);

        // Act - Request page 1 with 10 items
        $response = static::createClient()->request('GET', '/admin/companies.jsonld?page=1&itemsPerPage=10', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['hydra:totalItems' => 15]);
        self::assertCount(10, $response->toArray()['hydra:member']);

        // Act - Request page 2
        $response = static::createClient()->request('GET', '/admin/companies.jsonld?page=2&itemsPerPage=10', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertCount(5, $response->toArray()['hydra:member']);
    }

    public function testCompanyIncludesUsers(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne(['name' => 'Test Company']);

        // Act
        $response = static::createClient()->request('GET', '/admin/companies/' . $company->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertArrayHasKey('users', $response->toArray());
        self::assertIsArray($response->toArray()['users']);
    }
}
