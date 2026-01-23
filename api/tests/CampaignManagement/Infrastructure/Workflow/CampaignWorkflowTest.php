<?php

declare(strict_types=1);

namespace App\Tests\CampaignManagement\Infrastructure\Workflow;

use App\CampaignManagement\Domain\Model\Campaign;
use App\CampaignManagement\Domain\Model\Channel;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\CampaignFactory;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\ChannelFactory;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantCompanyFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Workflow\Exception\LogicException;
use Symfony\Component\Workflow\Registry;
use Symfony\Component\Workflow\WorkflowInterface;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class CampaignWorkflowTest extends KernelTestCase
{
    use ResetDatabase;
    use Factories;

    private WorkflowInterface $workflow;

    protected function setUp(): void
    {
        self::bootKernel();

        // Create a company for campaigns to use
        TenantCompanyFactory::createOne();

        // Get workflow directly by service ID
        $this->workflow = self::getContainer()->get('state_machine.campaign_status');
    }

    public function testCampaignStartsInDraftState(): void
    {
        $campaign = $this->unwrapCampaign(CampaignFactory::createOne());

        // Verify campaign starts in draft state
        $marking = $this->workflow->getMarking($campaign);
        self::assertTrue($marking->has('draft'), 'Campaign should be in draft state');
        self::assertSame('draft', $campaign->getStatus()->getValue());

        // Note: can('publish') returns false until campaign has channels and startDate (business rules)
    }

    public function testCanActivateCampaignWithChannels(): void
    {
        $campaignProxy = CampaignFactory::createOne([
            'startDate' => new \DateTimeImmutable(),
        ]);

        // Add a channel
        ChannelFactory::createOne(['campaign' => $campaignProxy]);

        // Refresh campaign to load channels and unwrap
        $campaignProxy = CampaignFactory::repository()->find($campaignProxy->getId());
        $campaign = $this->unwrapCampaign($campaignProxy);

        self::assertTrue($this->workflow->can($campaign, 'publish'));

        $this->workflow->apply($campaign, 'publish');

        self::assertSame('active', $campaign->getStatus()->getValue());
    }

    public function testCannotActivateCampaignWithoutChannels(): void
    {
        $campaign = $this->unwrapCampaign(CampaignFactory::createOne([
            'startDate' => new \DateTimeImmutable(),
        ]));

        // No channels added

        // Workflow should block activation
        self::assertFalse($this->workflow->can($campaign, 'publish'));

        $this->expectException(LogicException::class);
        // Guard message may not always be passed through, just verify transition is blocked
        $this->workflow->apply($campaign, 'publish');
    }

    public function testCannotActivateCampaignWithoutStartDate(): void
    {
        $campaignProxy = CampaignFactory::createOne([
            'startDate' => null,
        ]);

        ChannelFactory::createOne(['campaign' => $campaignProxy]);

        $campaignProxy = CampaignFactory::repository()->find($campaignProxy->getId());
        $campaign = $this->unwrapCampaign($campaignProxy);

        self::assertFalse($this->workflow->can($campaign, 'publish'));

        $this->expectException(LogicException::class);
        // Guard message may not always be passed through, just verify transition is blocked
        $this->workflow->apply($campaign, 'publish');
    }

    public function testCanPauseActiveCampaign(): void
    {
        $campaign = $this->createActiveCampaign();

        self::assertTrue($this->workflow->can($campaign, 'pause'));

        $this->workflow->apply($campaign, 'pause');

        self::assertSame('paused', $campaign->getStatus()->getValue());
    }

    public function testCanResumePausedCampaign(): void
    {
        $campaign = $this->createActiveCampaign();

        $this->workflow->apply($campaign, 'pause');
        self::assertSame('paused', $campaign->getStatus()->getValue());

        self::assertTrue($this->workflow->can($campaign, 'resume'));

        $this->workflow->apply($campaign, 'resume');

        self::assertSame('active', $campaign->getStatus()->getValue());
    }

    public function testCanCompleteCampaignWithEndDate(): void
    {
        $campaign = $this->createActiveCampaign([
            'endDate' => new \DateTimeImmutable(),
        ]);

        self::assertTrue($this->workflow->can($campaign, 'complete'));

        $this->workflow->apply($campaign, 'complete');

        self::assertSame('completed', $campaign->getStatus()->getValue());
    }

    public function testCannotCompleteCampaignWithoutEndDate(): void
    {
        $campaign = $this->createActiveCampaign([
            'endDate' => null,
        ]);

        self::assertFalse($this->workflow->can($campaign, 'complete'));

        $this->expectException(LogicException::class);
        // Guard message may not always be passed through, just verify transition is blocked
        $this->workflow->apply($campaign, 'complete');
    }

    public function testCanArchiveCompletedCampaign(): void
    {
        $campaign = $this->createActiveCampaign([
            'endDate' => new \DateTimeImmutable(),
        ]);

        $this->workflow->apply($campaign, 'complete');
        self::assertSame('completed', $campaign->getStatus()->getValue());

        self::assertTrue($this->workflow->can($campaign, 'archive'));

        $this->workflow->apply($campaign, 'archive');

        self::assertSame('archived', $campaign->getStatus()->getValue());
    }

    public function testCanRepublishCompletedCampaign(): void
    {
        $campaign = $this->createActiveCampaign([
            'endDate' => new \DateTimeImmutable(),
        ]);

        $this->workflow->apply($campaign, 'complete');

        self::assertTrue($this->workflow->can($campaign, 'reactivate'));

        $this->workflow->apply($campaign, 'reactivate');

        self::assertSame('active', $campaign->getStatus()->getValue());
    }

    private function createActiveCampaign(array $attributes = []): Campaign
    {
        $campaignProxy = CampaignFactory::createOne(array_merge([
            'startDate' => new \DateTimeImmutable(),
        ], $attributes));

        ChannelFactory::createOne(['campaign' => $campaignProxy]);

        // Reload and unwrap the campaign
        $campaignProxy = CampaignFactory::repository()->find($campaignProxy->getId());
        $campaign = method_exists($campaignProxy, '_real') ? $campaignProxy->_real() : $campaignProxy;

        $this->workflow->apply($campaign, 'publish');

        return $campaign;
    }

    private function unwrapCampaign($campaignProxy): Campaign
    {
        return method_exists($campaignProxy, '_real') ? $campaignProxy->_real() : $campaignProxy;
    }
}
