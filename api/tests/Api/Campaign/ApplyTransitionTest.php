<?php

declare(strict_types=1);

namespace App\Tests\Api\Campaign;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\CampaignFactory;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\ChannelFactory;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantCompanyFactory;
use App\Tests\ApiTestTrait;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Tests for POST /campaigns/{id}/apply-transition Custom Operation.
 */
final class ApplyTransitionTest extends ApiTestCase
{
    use ApiTestTrait;
    use Factories;
    use ResetDatabase;

    public function testApplyTransitionAsAnonymousFails(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        $response = static::createClient()->request('POST', '/campaigns/'.$campaign->getId().'/apply-transition', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'transition' => 'publish',
            ],
        ]);

        $this->assertResponseStatusCodeSame(401);
    }

    public function testApplyPublishTransitionSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne([
            'status' => 'draft',
            'company' => $company,
            'startDate' => new \DateTimeImmutable(),
        ]);

        // Create at least one channel (required by guard)
        ChannelFactory::createOne(['campaign' => $campaign]);

        $response = static::createClient()->request('POST', '/campaigns/'.$campaign->getId().'/apply-transition', [
            'auth_bearer' => static::createClientToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'transition' => 'publish',
            ],
        ]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertJsonContains([
            'status' => 'active',
        ]);
    }

    public function testApplyPauseTransitionSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne([
            'status' => 'active',
            'company' => $company,
        ]);

        $response = static::createClient()->request('POST', '/campaigns/'.$campaign->getId().'/apply-transition', [
            'auth_bearer' => static::createClientToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'transition' => 'pause',
            ],
        ]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertJsonContains([
            
            'status' => 'paused',
        ]);
    }

    public function testApplyResumeTransitionSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne([
            'status' => 'paused',
            'company' => $company,
        ]);

        $response = static::createClient()->request('POST', '/campaigns/'.$campaign->getId().'/apply-transition', [
            'auth_bearer' => static::createClientToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'transition' => 'resume',
            ],
        ]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertJsonContains([
            
            'status' => 'active',
        ]);
    }

    public function testApplyCompleteTransitionSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne([
            'status' => 'active',
            'company' => $company,
            'endDate' => new \DateTimeImmutable('-1 day'),
        ]);

        $response = static::createClient()->request('POST', '/campaigns/'.$campaign->getId().'/apply-transition', [
            'auth_bearer' => static::createClientToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'transition' => 'complete',
            ],
        ]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertJsonContains([
            
            'status' => 'completed',
        ]);
    }

    public function testApplyArchiveTransitionSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne([
            'status' => 'completed',
            'company' => $company,
        ]);

        $response = static::createClient()->request('POST', '/campaigns/'.$campaign->getId().'/apply-transition', [
            'auth_bearer' => static::createClientToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'transition' => 'archive',
            ],
        ]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertJsonContains([
            
            'status' => 'archived',
        ]);
    }

    public function testApplyReactivateTransitionSucceeds(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne([
            'status' => 'completed',
            'company' => $company,
            'endDate' => new \DateTimeImmutable('-30 days'),
        ]);

        $response = static::createClient()->request('POST', '/campaigns/'.$campaign->getId().'/apply-transition', [
            'auth_bearer' => static::createClientToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'transition' => 'reactivate',
            ],
        ]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertJsonContains([
            
            'status' => 'active',
        ]);
    }

    public function testApplyInvalidTransitionFails(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne([
            'status' => 'draft',
            'company' => $company,
        ]);

        // Try to pause a draft campaign (invalid transition)
        $response = static::createClient()->request('POST', '/campaigns/'.$campaign->getId().'/apply-transition', [
            'auth_bearer' => static::createClientToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'transition' => 'pause',
            ],
        ]);

        $this->assertResponseStatusCodeSame(422);
        $data = $response->toArray(false);
        $this->assertStringContainsString('cannot be applied', $data['detail']);
        $this->assertStringContainsString('Available transitions', $data['detail']);
    }

    public function testApplyTransitionWithInvalidTransitionName(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        $response = static::createClient()->request('POST', '/campaigns/'.$campaign->getId().'/apply-transition', [
            'auth_bearer' => static::createClientToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'transition' => 'invalid_transition',
            ],
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains([
            '@type' => 'ConstraintViolation',
            'violations' => [
                [
                    'propertyPath' => 'transition',
                ],
            ],
        ]);
    }

    public function testApplyPublishWithoutChannelsFails(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne([
            'status' => 'draft',
            'company' => $company,
            'startDate' => new \DateTimeImmutable(),
        ]);

        // No channels created - guard should block

        $response = static::createClient()->request('POST', '/campaigns/'.$campaign->getId().'/apply-transition', [
            'auth_bearer' => static::createClientToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'transition' => 'publish',
            ],
        ]);

        $this->assertResponseStatusCodeSame(422);
        $data = $response->toArray(false);
        $this->assertStringContainsString('cannot be applied', $data['detail']);
    }

    public function testApplyCompleteWithoutEndDateFails(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne([
            'status' => 'active',
            'company' => $company,
            'endDate' => null,
        ]);

        $response = static::createClient()->request('POST', '/campaigns/'.$campaign->getId().'/apply-transition', [
            'auth_bearer' => static::createClientToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'transition' => 'complete',
            ],
        ]);

        $this->assertResponseStatusCodeSame(422);
        $data = $response->toArray(false);
        $this->assertStringContainsString('cannot be applied', $data['detail']);
    }

    public function testApplyTransitionWithMissingTransitionField(): void
    {
        $company = TenantCompanyFactory::createOne();
        $campaign = CampaignFactory::createOne(['company' => $company]);

        $response = static::createClient()->request('POST', '/campaigns/'.$campaign->getId().'/apply-transition', [
            'auth_bearer' => static::createClientToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                // Missing 'transition' field
            ],
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains([
            '@type' => 'ConstraintViolation',
            'violations' => [
                [
                    'propertyPath' => 'transition',
                    'message' => 'La transition est requise',
                ],
            ],
        ]);
    }

    public function testApplyTransitionToNonExistentCampaign(): void
    {
        $response = static::createClient()->request('POST', '/campaigns/999999/apply-transition', [
            'auth_bearer' => static::createClientToken(),
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'transition' => 'publish',
            ],
        ]);

        $this->assertResponseStatusCodeSame(404);
    }
}
