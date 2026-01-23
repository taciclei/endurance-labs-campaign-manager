<?php

declare(strict_types=1);

namespace App\Tests\Settings\Infrastructure\ApiPlatform;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\Settings\Domain\Model\Settings;
use App\Settings\Domain\Model\ValueObject\InstanceName;
use App\Settings\Infrastructure\Doctrine\Repository\SettingsRepository;
use App\Tests\ApiTestTrait;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Integration tests for Settings API Platform Resource.
 *
 * Tests GET and PUT operations on /admin/settings endpoints.
 * Settings is a singleton entity (always ID=1).
 */
final class SettingsResourceTest extends ApiTestCase
{
    use ApiTestTrait;
    use ResetDatabase;

    private function getSettingsRepository(): SettingsRepository
    {
        return static::getContainer()->get('doctrine.orm.entity_manager')->getRepository(Settings::class);
    }

    private function getOrCreateSettings(): Settings
    {
        return $this->getSettingsRepository()->getInstance();
    }

    public function testGetSettingsReturnsSettingsDetails(): void
    {
        // Arrange
        $settings = $this->getOrCreateSettings();

        // Act
        $response = static::createClient()->request('GET', '/admin/settings/' . $settings->getId() . '', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/ld+json; charset=utf-8');
        self::assertJsonContains([
            '@type' => 'Settings',
            '@id' => '/admin/settings/' . $settings->getId(),
        ]);
        self::assertArrayHasKey('instanceName', $response->toArray());
        self::assertArrayHasKey('maintenanceMode', $response->toArray());
    }

    public function testUpdateSettingsUpdatesInstanceName(): void
    {
        // Arrange
        $settings = $this->getOrCreateSettings();

        // Act
        $response = static::createClient()->request('PUT', '/admin/settings/' . $settings->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/ld+json'],
            'json' => [
                'instanceName' => 'Updated Campaign Manager',
            ],
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            '@type' => 'Settings',
            'instanceName' => 'Updated Campaign Manager',
        ]);
    }

    public function testUpdateSettingsUpdatesBitlyApiKey(): void
    {
        // Arrange
        $settings = $this->getOrCreateSettings();

        // Act - Use PATCH for partial update
        $response = static::createClient()->request('PATCH', '/admin/settings/' . $settings->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => [
                'bitlyApiKey' => 'new_test_bitly_key_123',
            ],
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            '@type' => 'Settings',
            'hasBitlyApiKey' => true, // Should reflect that API key is now set
        ]);
        // API key itself should NOT be returned (write-only)
        self::assertArrayNotHasKey('bitlyApiKey', $response->toArray());
    }

    public function testUpdateSettingsToggleMaintenanceMode(): void
    {
        // Arrange
        $settings = $this->getOrCreateSettings();
        // Ensure maintenance is disabled initially
        $settings->disableMaintenance();
        $this->getSettingsRepository()->save($settings);

        // Act - Enable maintenance mode (use PATCH for partial update)
        $response = static::createClient()->request('PATCH', '/admin/settings/' . $settings->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => [
                'maintenanceMode' => true,
            ],
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            '@type' => 'Settings',
            'maintenanceMode' => true,
        ]);

        // Act - Disable maintenance mode (use PATCH for partial update)
        $response = static::createClient()->request('PATCH', '/admin/settings/' . $settings->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => [
                'maintenanceMode' => false,
            ],
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            '@type' => 'Settings',
            'maintenanceMode' => false,
        ]);
    }

    public function testUpdateSettingsUpdatesMultipleFields(): void
    {
        // Arrange
        $settings = $this->getOrCreateSettings();

        // Act
        $response = static::createClient()->request('PUT', '/admin/settings/' . $settings->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/ld+json'],
            'json' => [
                'instanceName' => 'Multi-Update Test',
                'bitlyApiKey' => 'multi_update_key_456',
                'maintenanceMode' => true,
            ],
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            '@type' => 'Settings',
            'instanceName' => 'Multi-Update Test',
            'hasBitlyApiKey' => true,
            'maintenanceMode' => true,
        ]);
    }

    public function testGetSettingsShowsHasBitlyApiKeyIndicator(): void
    {
        // Arrange - Create settings with Bitly API key
        $settings = $this->getOrCreateSettings();
        $settings->setBitlyApiKey('test_bitly_key_secret');
        $this->getSettingsRepository()->save($settings);

        // Act
        $response = static::createClient()->request('GET', '/admin/settings/' . $settings->getId() . '', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        // Assert
        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            'hasBitlyApiKey' => true, // Indicator should be true
        ]);
        // API key itself should NOT be returned (write-only)
        self::assertArrayNotHasKey('bitlyApiKey', $response->toArray());
    }

    public function testAnonymousCannotAccessSettings(): void
    {
        // Arrange
        $settings = $this->getOrCreateSettings();

        // Act
        static::createClient()->request('GET', '/admin/settings/' . $settings->getId() . '');

        // Assert
        self::assertResponseStatusCodeSame(401);
    }

    public function testRegularUserCannotAccessSettings(): void
    {
        // Arrange
        $settings = $this->getOrCreateSettings();

        // Act
        static::createClient()->request('GET', '/admin/settings/' . $settings->getId() . '', [
            'auth_bearer' => static::createClientToken(),
        ]);

        // Assert
        self::assertResponseStatusCodeSame(403);
    }

    public function testRegularUserCannotUpdateSettings(): void
    {
        // Arrange
        $settings = $this->getOrCreateSettings();

        // Act
        static::createClient()->request('PUT', '/admin/settings/' . $settings->getId() . '.jsonld', [
            'auth_bearer' => static::createClientToken(),
            'headers' => ['Content-Type' => 'application/ld+json'],
            'json' => [
                'instanceName' => 'Hacked Name',
            ],
        ]);

        // Assert
        self::assertResponseStatusCodeSame(403);
    }

    public function testSettingsIsSingleton(): void
    {
        // Arrange - Create first settings instance
        $settings = $this->getOrCreateSettings();

        // Act - Try to create another (should not be possible via API - no POST operation)
        // We can only verify that there's only one instance by checking repository behavior
        // This is more of a repository test, but we can verify GET always returns same ID

        // Assert
        $response = static::createClient()->request('GET', '/admin/settings/' . $settings->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
        ]);

        self::assertResponseIsSuccessful();
        // In a true singleton pattern, this would always be ID=1
        // API Platform uses @id (IRI) instead of numeric id in JSON-LD
        $responseData = $response->toArray();
        self::assertArrayHasKey('@id', $responseData);
        self::assertStringContainsString((string) $settings->getId(), $responseData['@id']);
    }

    public function testUpdateSettingsWithEmptyInstanceNameFails(): void
    {
        // Arrange
        $settings = $this->getOrCreateSettings();

        // Act
        $response = static::createClient()->request('PUT', '/admin/settings/' . $settings->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/ld+json'],
            'json' => [
                'instanceName' => '', // Empty string should fail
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

    public function testTimestampsAreUpdated(): void
    {
        // Arrange
        $settings = $this->getOrCreateSettings();
        $originalUpdatedAt = $settings->getUpdatedAt();

        // Wait a moment to ensure timestamp difference
        sleep(1);

        // Act - Update settings
        static::createClient()->request('PUT', '/admin/settings/' . $settings->getId() . '.jsonld', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/ld+json'],
            'json' => [
                'instanceName' => 'Timestamp Test',
            ],
        ]);

        // Assert
        self::assertResponseIsSuccessful();

        // Reload entity from repository to check updatedAt
        $settingsRepository = $this->getSettingsRepository();
        $updatedSettings = $settingsRepository->getInstance();
        $newUpdatedAt = $updatedSettings->getUpdatedAt();

        self::assertNotNull($newUpdatedAt);
        self::assertGreaterThan($originalUpdatedAt, $newUpdatedAt);
    }
}
