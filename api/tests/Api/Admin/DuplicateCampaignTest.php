<?php

declare(strict_types=1);

namespace App\Tests\Api\Admin;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\CampaignFactory;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\ChannelFactory;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantCompanyFactory;
use App\Tests\ApiTestTrait;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Tests for POST /admin/campaigns/{id}/duplicate Custom Operation.
 */
final class DuplicateCampaignTest extends ApiTestCase
{
    use ApiTestTrait;
    use Factories;
    use ResetDatabase;

    public function testDuplicateCampaignAsAnonymousFails(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        $response = static::createClient()->request('POST', '/admin/campaigns/'.$campaign->getId().'/duplicate', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'newName' => 'Duplicated Campaign',
            ],
        ]);

        $this->assertResponseStatusCodeSame(401);
    }

    public function testDuplicateCampaignAsUserFails(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        $response = static::createClient()->request('POST', '/admin/campaigns/'.$campaign->getId().'/duplicate', [
            'auth_bearer' => static::createClientToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'newName' => 'Duplicated Campaign',
            ],
        ]);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testDuplicateCampaignAsAdminSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne();
        $sourceCampaign = CampaignFactory::createOne([
            'name' => 'Source Campaign',
            'status' => 'active',
            'company' => $company,
            'startDate' => new \DateTimeImmutable('2024-01-01'),
            'endDate' => new \DateTimeImmutable('2024-01-31'),
        ]);

        $response = static::createClient()->request('POST', '/admin/campaigns/'.$sourceCampaign->getId().'/duplicate', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'newName' => 'Duplicated Campaign',
                'duplicateChannels' => false,
                'keepDates' => true,
            ],
        ]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertResponseHeaderSame('content-type', 'application/ld+json; charset=utf-8');
        $this->assertJsonContains([
            '@type' => 'Campaign',
            'name' => 'Duplicated Campaign',
            'status' => 'draft', // Always draft after duplication
        ]);

        // Verify new campaign is created
        $data = $response->toArray();
        $this->assertNotEquals($sourceCampaign->getId(), $data['id']);
        $this->assertEquals('draft', $data['status']); // Forced to draft
    }

    public function testDuplicateCampaignWithChannels(): void
    {
        $company = TenantCompanyFactory::createOne();
        $sourceCampaign = CampaignFactory::createOne([
            'name' => 'Source Campaign',
            'company' => $company,
        ]);

        // Create channels for source campaign
        ChannelFactory::createMany(3, [
            'campaign' => $sourceCampaign,
        ]);

        $response = static::createClient()->request('POST', '/admin/campaigns/'.$sourceCampaign->getId().'/duplicate', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'newName' => 'Duplicated with Channels',
                'duplicateChannels' => true,
                'keepDates' => false,
            ],
        ]);

        $this->assertResponseStatusCodeSame(201);
        $data = $response->toArray();

        // Verify channels were duplicated
        $this->assertArrayHasKey('channels', $data);
        $this->assertCount(3, $data['channels']);

        // Verify channel names have " (copie)" suffix
        foreach ($data['channels'] as $channel) {
            $this->assertStringContainsString('(copie)', $channel['name']);
        }
    }

    public function testDuplicateCampaignWithoutChannels(): void
    {
        $company = TenantCompanyFactory::createOne();
        $sourceCampaign = CampaignFactory::createOne([
            'name' => 'Source Campaign',
            'company' => $company,
        ]);

        // Create channels for source campaign
        ChannelFactory::createMany(2, [
            'campaign' => $sourceCampaign,
        ]);

        $response = static::createClient()->request('POST', '/admin/campaigns/'.$sourceCampaign->getId().'/duplicate', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'newName' => 'Duplicated without Channels',
                'duplicateChannels' => false,
            ],
        ]);

        $this->assertResponseStatusCodeSame(201);
        $data = $response->toArray();

        // Verify channels were NOT duplicated
        $this->assertArrayHasKey('channels', $data);
        $this->assertCount(0, $data['channels']);
    }

    public function testDuplicateCampaignKeepDates(): void
    {
        $company = TenantCompanyFactory::createOne();
        $startDate = new \DateTimeImmutable('2024-06-01');
        $endDate = new \DateTimeImmutable('2024-06-30');

        $sourceCampaign = CampaignFactory::createOne([
            'name' => 'Source Campaign',
            'company' => $company,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);

        $response = static::createClient()->request('POST', '/admin/campaigns/'.$sourceCampaign->getId().'/duplicate', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'newName' => 'Keep Original Dates',
                'keepDates' => true,
            ],
        ]);

        $this->assertResponseStatusCodeSame(201);
        $data = $response->toArray();

        // Verify dates are preserved
        $this->assertEquals($startDate->format('Y-m-d'), (new \DateTimeImmutable($data['startDate']))->format('Y-m-d'));
        $this->assertEquals($endDate->format('Y-m-d'), (new \DateTimeImmutable($data['endDate']))->format('Y-m-d'));
    }

    public function testDuplicateCampaignRecalculateDates(): void
    {
        $company = TenantCompanyFactory::createOne();
        $pastStart = new \DateTimeImmutable('-60 days');
        $pastEnd = new \DateTimeImmutable('-30 days');

        $sourceCampaign = CampaignFactory::createOne([
            'name' => 'Past Campaign',
            'company' => $company,
            'startDate' => $pastStart,
            'endDate' => $pastEnd,
        ]);

        $response = static::createClient()->request('POST', '/admin/campaigns/'.$sourceCampaign->getId().'/duplicate', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'newName' => 'Recalculated Dates',
                'keepDates' => false,
            ],
        ]);

        $this->assertResponseStatusCodeSame(201);
        $data = $response->toArray();

        // Verify dates are recalculated from today
        $today = new \DateTimeImmutable();
        $newStart = new \DateTimeImmutable($data['startDate']);
        $newEnd = new \DateTimeImmutable($data['endDate']);

        // Start date should be close to today (within 1 day tolerance)
        $this->assertEqualsWithDelta(0, $today->diff($newStart)->days, 1);

        // Duration should be approximately preserved (30 days)
        // Allow 1 day tolerance due to DateInterval month/day handling
        $originalDuration = $pastStart->diff($pastEnd)->days;
        $newDuration = $newStart->diff($newEnd)->days;
        $this->assertEqualsWithDelta($originalDuration, $newDuration, 1);
    }

    public function testDuplicateCampaignWithMissingName(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        $response = static::createClient()->request('POST', '/admin/campaigns/'.$campaign->getId().'/duplicate', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                // Missing 'newName'
                'duplicateChannels' => true,
            ],
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains([
            '@type' => 'ConstraintViolation',
            'violations' => [
                [
                    'propertyPath' => 'newName',
                    'message' => 'Le nom de la campagne est requis',
                ],
            ],
        ]);
    }

    public function testDuplicateNonExistentCampaign(): void
    {
        $response = static::createClient()->request('POST', '/admin/campaigns/999999/duplicate', [
            'auth_bearer' => static::createSuperAdminToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'newName' => 'Duplicate of Nothing',
            ],
        ]);

        $this->assertResponseStatusCodeSame(500);
    }
}
