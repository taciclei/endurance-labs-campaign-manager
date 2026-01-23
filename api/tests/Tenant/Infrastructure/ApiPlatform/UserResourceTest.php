<?php

declare(strict_types=1);

namespace App\Tests\Tenant\Infrastructure\ApiPlatform;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantCompanyFactory;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantUserFactory;
use App\Tests\ApiTestTrait;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Integration tests for User API Platform Resource.
 *
 * Tests CRUD operations on /admin/users endpoints.
 */
final class UserResourceTest extends ApiTestCase
{
    use ApiTestTrait;
    use ResetDatabase;
    use Factories;

    public function testGetCollectionReturnsUsers(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        TenantUserFactory::createMany(5, ['company' => $company]);

        // Act
        $response = static::createClient()->request('GET', '/admin/users.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/ld+json; charset=utf-8');
        self::assertJsonContains([
            '@context' => '/contexts/TenantUser',
            '@type' => 'hydra:Collection',
            'hydra:totalItems' => 6, // 5 created + 1 from createSuperAdminToken()
        ]);
        self::assertCount(6, $response->toArray()['hydra:member']);
    }

    public function testGetUserReturnsUserDetails(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne(['name' => 'Acme Corp']);
        $user = TenantUserFactory::createOne([
            'email' => 'john.doe@example.com',
            'firstName' => 'John',
            'lastName' => 'Doe',
            'company' => $company,
        ]);

        // Act
        $response = static::createClient()->request('GET', '/admin/users/' . $user->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            '@type' => 'TenantUser',
            'email' => 'john.doe@example.com',
            'firstName' => 'John',
            'lastName' => 'Doe',
            'fullName' => 'John Doe',
        ]);

        // Verify company is an IRI string
        $data = $response->toArray();
        self::assertArrayHasKey('company', $data);
        self::assertIsString($data['company']);
        self::assertStringContainsString('/admin/companies/', $data['company']);
    }

    public function testCreateUserInvitesNewUser(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();

        // Act
        $response = static::createClient()->request('POST', '/admin/users.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'json' => [
                'email' => 'new.user@example.com',
                'firstName' => 'Jane',
                'lastName' => 'Smith',
                'company' => '/admin/companies/' . $company->getId(),
                'roles' => ['OIDC_USER'],
                'active' => false,
            ],
        ]);

        // Assert
        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            '@type' => 'TenantUser',
            'email' => 'new.user@example.com',
            'firstName' => 'Jane',
            'lastName' => 'Smith',
            'fullName' => 'Jane Smith',
            'active' => false,
        ]);
        self::assertMatchesRegularExpression('~^/admin/users/\d+$~', $response->toArray()['@id']);
    }

    public function testCreateUserValidatesEmailFormat(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();

        // Act
        static::createClient()->request('POST', '/admin/users.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'json' => [
                'email' => 'invalid-email', // Invalid format
                'firstName' => 'John',
                'lastName' => 'Doe',
                'company' => '/admin/companies/' . $company->getId(),
            ],
        ]);

        // Assert
        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains([
            'hydra:title' => 'An error occurred',
        ]);
    }

    public function testCreateUserEnforcesUniqueEmail(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        TenantUserFactory::createOne(['email' => 'existing@example.com']);

        // Act - Try to create user with same email
        static::createClient()->request('POST', '/admin/users.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'json' => [
                'email' => 'existing@example.com',
                'firstName' => 'John',
                'lastName' => 'Doe',
                'company' => '/admin/companies/' . $company->getId(),
            ],
        ]);

        // Assert - Doctrine throws 500 for unique constraint violations
        self::assertResponseStatusCodeSame(500);
    }

    public function testUpdateUserUpdatesExistingUser(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $user = TenantUserFactory::createOne([
            'firstName' => 'Old Name',
            'company' => $company,
        ]);

        // Act
        static::createClient()->request('PUT', '/admin/users/' . $user->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'json' => [
                'email' => $user->getEmail(),
                'firstName' => 'New Name',
                'lastName' => $user->getLastName(),
                'company' => '/admin/companies/' . $company->getId(),
            ],
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            '@id' => '/admin/users/' . $user->getId(),
            'firstName' => 'New Name',
        ]);
    }

    public function testPatchUserPartiallyUpdatesUser(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $user = TenantUserFactory::createOne([
            'firstName' => 'John',
            'active' => false,
            'company' => $company,
        ]);

        // Act - Only update active status
        static::createClient()->request('PATCH', '/admin/users/' . $user->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => [
                'active' => true,
            ],
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            'firstName' => 'John', // Unchanged
            'active' => true, // Updated
        ]);
    }

    public function testDeleteUserRemovesUser(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $user = TenantUserFactory::createOne(['company' => $company]);
        $userId = $user->getId();

        // Act
        static::createClient()->request('DELETE', '/admin/users/' . $userId . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseStatusCodeSame(204);

        // Verify user no longer exists
        static::createClient()->request('GET', '/admin/users/' . $userId . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);
        self::assertResponseStatusCodeSame(404);
    }

    public function testSearchFilterByEmail(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        TenantUserFactory::createOne(['email' => 'john.doe@example.com', 'company' => $company]);
        TenantUserFactory::createOne(['email' => 'jane.smith@example.com', 'company' => $company]);
        TenantUserFactory::createOne(['email' => 'bob.johnson@example.com', 'company' => $company]);

        // Act - Search for "john"
        $response = static::createClient()->request('GET', '/admin/users.jsonld?email=john', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['hydra:totalItems' => 2]); // john.doe and bob.johnson
    }

    public function testSearchFilterByFirstName(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        TenantUserFactory::createOne(['firstName' => 'Alice', 'company' => $company]);
        TenantUserFactory::createOne(['firstName' => 'Bob', 'company' => $company]);
        TenantUserFactory::createOne(['firstName' => 'Alice', 'company' => $company]);

        // Act
        $response = static::createClient()->request('GET', '/admin/users.jsonld?firstName=Alice', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['hydra:totalItems' => 2]);
    }

    public function testFilterByCompany(): void
    {
        // Arrange
        $company1 = TenantCompanyFactory::createOne(['name' => 'Company 1']);
        $company2 = TenantCompanyFactory::createOne(['name' => 'Company 2']);

        TenantUserFactory::createMany(3, ['company' => $company1]);
        TenantUserFactory::createMany(2, ['company' => $company2]);

        // Act - Filter by company 1
        $response = static::createClient()->request(
            'GET',
            '/admin/users.jsonld?company=/admin/companies/' . $company1->getId(),
            [
                'auth_bearer' => static::createSuperAdminToken(),
            ]
        );

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['hydra:totalItems' => 3]);
    }

    public function testOrderByLastName(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        TenantUserFactory::createOne(['lastName' => 'Zebra', 'company' => $company]);
        TenantUserFactory::createOne(['lastName' => 'Alpha', 'company' => $company]);
        TenantUserFactory::createOne(['lastName' => 'Beta', 'company' => $company]);

        // Act - Order by lastName ascending
        $response = static::createClient()->request('GET', '/admin/users.jsonld?order[lastName]=asc', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        $members = $response->toArray()['hydra:member'];

        // Filter to only the test users (exclude 'User' from createSuperAdminToken)
        $testUsers = array_filter($members, fn($user) => in_array($user['lastName'], ['Alpha', 'Beta', 'Zebra']));
        $testUsers = array_values($testUsers); // Re-index array

        self::assertCount(3, $testUsers);
        self::assertSame('Alpha', $testUsers[0]['lastName']);
        self::assertSame('Beta', $testUsers[1]['lastName']);
        self::assertSame('Zebra', $testUsers[2]['lastName']);
    }

    public function testPaginationWorks(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        TenantUserFactory::createMany(15, ['company' => $company]);

        // Act - Request page 1 with 10 items
        $response = static::createClient()->request('GET', '/admin/users.jsonld?page=1&itemsPerPage=10', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['hydra:totalItems' => 16]); // 15 created + 1 from createSuperAdminToken()
        self::assertCount(10, $response->toArray()['hydra:member']);

        // Act - Request page 2
        $response = static::createClient()->request('GET', '/admin/users.jsonld?page=2&itemsPerPage=10', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertCount(6, $response->toArray()['hydra:member']); // 16 total - 10 on page 1 = 6
    }

    public function testUserIsSuperAdminMethod(): void
    {
        // Arrange
        $superAdmin = TenantUserFactory::new()->asSuperAdmin()->create()->_real();
        $regularUser = TenantUserFactory::new()->asClient()->create()->_real();

        // Act
        $superAdminResponse = static::createClient()->request('GET', '/admin/users/' . $superAdmin->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);
        $regularUserResponse = static::createClient()->request('GET', '/admin/users/' . $regularUser->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertTrue($superAdminResponse->toArray()['isSuperAdmin']);
        self::assertFalse($regularUserResponse->toArray()['isSuperAdmin']);
    }

    public function testUserRolesAreExposed(): void
    {
        // Arrange
        $company = TenantCompanyFactory::createOne();
        $user = TenantUserFactory::createOne([
            'roles' => ['OIDC_USER', 'OIDC_ADMIN'],
            'company' => $company,
        ]);

        // Act
        $response = static::createClient()->request('GET', '/admin/users/' . $user->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        $data = $response->toArray();
        self::assertContains('OIDC_USER', $data['roles']);
        self::assertContains('OIDC_ADMIN', $data['roles']);
        self::assertContains('ROLE_USER', $data['roles']); // Auto-added by entity
    }
}
