<?php

declare(strict_types=1);

namespace App\Tests\MessageHandler;

use App\CampaignManagement\Domain\Model\Campaign;
use App\CampaignManagement\Domain\Model\Channel;
use App\Analytics\Domain\Model\Click;
use App\Tenant\Domain\Model\Company;
use App\Settings\Domain\Model\Settings;
use App\Message\BitlySyncMessage;
use App\MessageHandler\BitlySyncMessageHandler;
use App\Settings\Infrastructure\Doctrine\Repository\SettingsRepository;
use App\Settings\Domain\Model\ValueObject\InstanceName;
use App\Service\BitlyService;
use App\Tests\ApiTestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\NullLogger;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class BitlySyncMessageHandlerTest extends ApiTestCase
{
    use ResetDatabase;
    use Factories;

    private BitlyService&MockObject $bitlyServiceMock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bitlyServiceMock = $this->createMock(BitlyService::class);
    }

    public function testSyncWithNoApiKeyDoesNothing(): void
    {
        // No settings means no API key
        $handler = $this->createHandler();

        $message = new BitlySyncMessage(days: 7);
        $handler($message);

        // Should not throw any exception
        self::assertTrue(true);
    }

    public function testSyncWithApiKeyFetchesClicks(): void
    {
        // Create settings with API key
        $settings = $this->createSettings('test_api_key');

        // Create test data
        $company = $this->createCompany();
        $campaign = $this->createCampaign($company, 'active');
        $channel = $this->createChannel($campaign, 'bit.ly/test123');

        // Mock BitlyService responses
        $this->bitlyServiceMock
            ->expects(self::once())
            ->method('getClickStats')
            ->with('bit.ly/test123', 'test_api_key', 'day', 7)
            ->willReturn([
                'total_clicks' => 150,
                'clicks' => [
                    ['date' => '2024-01-15', 'clicks' => 100],
                    ['date' => '2024-01-16', 'clicks' => 50],
                ],
            ]);

        $this->bitlyServiceMock
            ->expects(self::once())
            ->method('getClicksByCountry')
            ->with('bit.ly/test123', 'test_api_key', 'day', 7)
            ->willReturn([
                ['country' => 'FR', 'clicks' => 100],
                ['country' => 'US', 'clicks' => 50],
            ]);

        $handler = $this->createHandler();
        $message = new BitlySyncMessage(days: 7);
        $handler($message);

        // Verify clicks were created
        $clicks = $this->getEntityManager()->getRepository(Click::class)->findBy(['channel' => $channel]);
        self::assertNotEmpty($clicks);
    }

    public function testSyncSpecificCampaign(): void
    {
        $settings = $this->createSettings('test_api_key');

        $company = $this->createCompany();
        $campaign1 = $this->createCampaign($company, 'active');
        $campaign2 = $this->createCampaign($company, 'active');
        $channel1 = $this->createChannel($campaign1, 'bit.ly/campaign1');
        $channel2 = $this->createChannel($campaign2, 'bit.ly/campaign2');

        // Should only sync campaign1
        $this->bitlyServiceMock
            ->expects(self::once())
            ->method('getClickStats')
            ->with('bit.ly/campaign1', 'test_api_key', 'day', 30)
            ->willReturn([
                'total_clicks' => 10,
                'clicks' => [['date' => '2024-01-15', 'clicks' => 10]],
            ]);

        $this->bitlyServiceMock
            ->expects(self::once())
            ->method('getClicksByCountry')
            ->willReturn([]);

        $handler = $this->createHandler();
        $message = new BitlySyncMessage(campaignId: $campaign1->getId(), days: 30);
        $handler($message);

        self::assertTrue(true);
    }

    public function testSyncSkipsChannelWithoutBitlink(): void
    {
        $settings = $this->createSettings('test_api_key');

        $company = $this->createCompany();
        $campaign = $this->createCampaign($company, 'active');
        $channel = $this->createChannel($campaign, null); // No bitlink

        // BitlyService should not be called
        $this->bitlyServiceMock
            ->expects(self::never())
            ->method('getClickStats');

        $handler = $this->createHandler();
        $message = new BitlySyncMessage(campaignId: $campaign->getId(), days: 7);
        $handler($message);

        self::assertTrue(true);
    }

    public function testSyncWithEmptyClicksDoesNotCreateRecords(): void
    {
        $settings = $this->createSettings('test_api_key');

        $company = $this->createCompany();
        $campaign = $this->createCampaign($company, 'active');
        $channel = $this->createChannel($campaign, 'bit.ly/empty');

        $this->bitlyServiceMock
            ->expects(self::once())
            ->method('getClickStats')
            ->willReturn([
                'total_clicks' => 0,
                'clicks' => [],
            ]);

        // getClicksByCountry is NOT called when clicks array is empty (early return)
        $this->bitlyServiceMock
            ->expects(self::never())
            ->method('getClicksByCountry');

        $handler = $this->createHandler();
        $message = new BitlySyncMessage(days: 7);
        $handler($message);

        $clicks = $this->getEntityManager()->getRepository(Click::class)->findBy(['channel' => $channel]);
        self::assertEmpty($clicks);
    }

    public function testSyncUpdatesExistingClicks(): void
    {
        $settings = $this->createSettings('test_api_key');

        $company = $this->createCompany();
        $campaign = $this->createCampaign($company, 'active');
        $channel = $this->createChannel($campaign, 'bit.ly/update');

        // Create existing click
        $existingClick = new Click();
        $existingClick->setChannel($channel);
        $existingClick->setClickedAt(new \DateTimeImmutable('2024-01-15'));
        $existingClick->setCountry('FR');
        $existingClick->setCount(50);
        $this->getEntityManager()->persist($existingClick);
        $this->getEntityManager()->flush();

        $this->bitlyServiceMock
            ->expects(self::once())
            ->method('getClickStats')
            ->willReturn([
                'total_clicks' => 100,
                'clicks' => [['date' => '2024-01-15', 'clicks' => 100]],
            ]);

        $this->bitlyServiceMock
            ->expects(self::once())
            ->method('getClicksByCountry')
            ->willReturn([['country' => 'FR', 'clicks' => 100]]);

        $handler = $this->createHandler();
        $message = new BitlySyncMessage(days: 7);
        $handler($message);

        // Refresh entity
        $this->getEntityManager()->refresh($existingClick);

        // Count should be updated
        self::assertEquals(100, $existingClick->getCount());
    }

    public function testSyncHandlesApiError(): void
    {
        $settings = $this->createSettings('test_api_key');

        $company = $this->createCompany();
        $campaign = $this->createCampaign($company, 'active');
        $channel = $this->createChannel($campaign, 'bit.ly/error');

        // Mock to throw exception
        $this->bitlyServiceMock
            ->expects(self::once())
            ->method('getClickStats')
            ->willThrowException(new \RuntimeException('API Error'));

        $handler = $this->createHandler();
        $message = new BitlySyncMessage(days: 7);

        // Should not throw, error is logged
        $handler($message);

        self::assertTrue(true);
    }

    private function createHandler(): BitlySyncMessageHandler
    {
        return new BitlySyncMessageHandler(
            $this->bitlyServiceMock,
            $this->getEntityManager(),
            $this->getContainer()->get(SettingsRepository::class),
            new NullLogger()
        );
    }

    private function createSettings(string $apiKey): Settings
    {
        $settings = Settings::create(InstanceName::fromString('Test Instance'));
        $settings->setBitlyApiKey($apiKey);

        $this->getEntityManager()->persist($settings);
        $this->getEntityManager()->flush();

        return $settings;
    }

    private function createCompany(): Company
    {
        $company = new Company();
        $company->setName('Test Company');
        $company->setEmail('test@example.com');
        $company->setActive(true);

        $this->getEntityManager()->persist($company);
        $this->getEntityManager()->flush();

        return $company;
    }

    private function createCampaign(Company $company, string $status): Campaign
    {
        $campaign = new Campaign();
        $campaign->setName('Test Campaign ' . uniqid());
        $campaign->setStatus($status);
        $campaign->setCompany($company);

        $this->getEntityManager()->persist($campaign);
        $this->getEntityManager()->flush();

        return $campaign;
    }

    private function createChannel(Campaign $campaign, ?string $bitlink): Channel
    {
        $channel = new Channel();
        $channel->setName('Test Channel ' . uniqid());
        $channel->setTargetUrl('https://example.com/' . uniqid());
        $channel->setType('web'); // Required field
        $channel->setBitlink($bitlink);
        $channel->setCampaign($campaign);

        $this->getEntityManager()->persist($channel);
        $this->getEntityManager()->flush();

        return $channel;
    }
}
