<?php

declare(strict_types=1);

namespace App\Tests\Api\Admin;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantCompanyFactory;
use App\Tests\ApiTestTrait;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class CompanyTest extends ApiTestCase
{
    use ApiTestTrait;
    use Factories;
    use ResetDatabase;

    public function testGetCollectionAsAnonymousFails(): void
    {
        $response = static::createClient()->request('GET', '/admin/companies');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testGetCollectionAsAdminSucceeds(): void
    {
        // Create test companies
        TenantCompanyFactory::createMany(5);

        $response = static::createClient()->request('GET', '/admin/companies', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/ld+json; charset=utf-8');
        $this->assertJsonContains([
            '@context' => '/contexts/Company',
            '@type' => 'hydra:Collection',
        ]);
        $this->assertCount(5, $response->toArray()['hydra:member']);
    }

    public function testGetItemAsAdminSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne([
            'name' => 'Test Company',
            'email' => 'test@company.com',
        ]);

        $response = static::createClient()->request('GET', '/admin/companies/'.$company->getId(), [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertJsonContains([
            '@type' => 'Company',
            'name' => 'Test Company',
            'email' => 'test@company.com',
        ]);
    }

    public function testCreateAsAdminSucceeds(): void
    {
        $response = static::createClient()->request('POST', '/admin/companies', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [

                'Content-Type' => 'application/ld+json',
            ],
            'json' => [
                'name' => 'New Company',
                'email' => 'new@company.com',
                'phone' => '+33 1 23 45 67 89',
                'address' => '123 Main St, Paris',
                'active' => true,
            ],
        ]);

        // Debug: print response if not 201
        if ($response->getStatusCode() !== 201) {
            echo "\nResponse Status: " . $response->getStatusCode() . "\n";
            echo "Response Body: " . $response->getContent(false) . "\n";
            if (method_exists($response, 'getInfo')) {
                echo "Response Info: " . json_encode($response->getInfo(), JSON_PRETTY_PRINT) . "\n";
            }
        }

        $this->assertResponseStatusCodeSame(201);
        $this->assertJsonContains([
            '@type' => 'Company',
            'name' => 'New Company',
            'email' => 'new@company.com',
            'active' => true,
        ]);
    }

    public function testUpdateAsAdminSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne([
            'name' => 'Original Name',
        ]);

        $response = static::createClient()->request('PUT', '/admin/companies/'.$company->getId(), [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
                'Content-Type' => 'application/ld+json',
            ],
            'json' => [
                'name' => 'Updated Name',
                'email' => 'updated@company.com',
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertJsonContains([
            '@type' => 'Company',
            'name' => 'Updated Name',
            'email' => 'updated@company.com',
        ]);
    }

    public function testDeleteAsAdminSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne();

        static::createClient()->request('DELETE', '/admin/companies/'.$company->getId(), [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
            ],
        ]);

        $this->assertResponseStatusCodeSame(204);
    }

    public function testCreateWithInvalidDataFails(): void
    {
        $response = static::createClient()->request('POST', '/admin/companies', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => [
                
                'Content-Type' => 'application/ld+json',
            ],
            'json' => [
                'name' => '', // Invalid: required field empty
            ],
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains([
            '@type' => 'ConstraintViolation',
        ]);
    }

}
