<?php

declare(strict_types=1);

namespace App\Tests\Settings\Application\Command\UpdateSettings;

use App\Settings\Application\Command\UpdateSettings\UpdateSettingsCommand;
use App\Settings\Application\Command\UpdateSettings\UpdateSettingsHandler;
use App\Settings\Domain\Model\Settings;
use App\Settings\Infrastructure\Doctrine\Repository\SettingsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Integration tests for UpdateSettingsHandler.
 */
final class UpdateSettingsHandlerTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private SettingsRepository $repository;
    private UpdateSettingsHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $kernel = self::bootKernel();
        $container = $kernel->getContainer();

        $this->entityManager = $container->get('doctrine.orm.entity_manager');
        $this->repository = $this->entityManager->getRepository(Settings::class);

        // Mock LoggerInterface instead of fetching from container
        $logger = $this->createMock(LoggerInterface::class);
        $this->handler = new UpdateSettingsHandler($this->repository, $logger);

        // Clean database before each test
        $this->cleanDatabase();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->entityManager->close();
    }

    private function cleanDatabase(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement('TRUNCATE TABLE settings CASCADE');
    }

    public function testHandlerUpdatesInstanceName(): void
    {
        $command = new UpdateSettingsCommand(
            instanceName: 'My Custom Platform',
        );

        ($this->handler)($command);

        $settings = $this->repository->getInstance();
        self::assertSame('My Custom Platform', $settings->getInstanceName()->toString());
    }

    public function testHandlerUpdatesInstanceUrl(): void
    {
        $command = new UpdateSettingsCommand(
            instanceName: 'Endurance Labs',
            instanceUrl: 'https://platform.example.com',
        );

        ($this->handler)($command);

        $settings = $this->repository->getInstance();
        self::assertSame('https://platform.example.com', $settings->getInstanceUrl());
    }

    public function testHandlerUpdatesInstanceLogo(): void
    {
        $command = new UpdateSettingsCommand(
            instanceName: 'Endurance Labs',
            instanceLogo: '/images/custom-logo.svg',
        );

        ($this->handler)($command);

        $settings = $this->repository->getInstance();
        self::assertSame('/images/custom-logo.svg', $settings->getInstanceLogo());
    }

    public function testHandlerUpdatesBitlyApiKey(): void
    {
        $command = new UpdateSettingsCommand(
            instanceName: 'Endurance Labs',
            bitlyApiKey: 'new_bitly_key_789',
        );

        ($this->handler)($command);

        $settings = $this->repository->getInstance();
        self::assertTrue($settings->hasBitlyApiKey());
        self::assertSame('new_bitly_key_789', $settings->getBitlyApiKey());
    }

    public function testHandlerUpdatesBrevoApiKey(): void
    {
        $command = new UpdateSettingsCommand(
            instanceName: 'Endurance Labs',
            brevoApiKey: 'new_brevo_key_101112',
        );

        ($this->handler)($command);

        $settings = $this->repository->getInstance();
        self::assertTrue($settings->hasBrevoApiKey());
        self::assertSame('new_brevo_key_101112', $settings->getBrevoApiKey());
    }

    public function testHandlerEnablesMaintenanceMode(): void
    {
        $command = new UpdateSettingsCommand(
            instanceName: 'Endurance Labs',
            maintenanceMode: true,
            maintenanceMessage: 'Platform is currently under maintenance.',
        );

        ($this->handler)($command);

        $settings = $this->repository->getInstance();
        $maintenanceMode = $settings->getMaintenanceMode();

        self::assertTrue($maintenanceMode->isEnabled());
        self::assertSame('Platform is currently under maintenance.', $maintenanceMode->getMessage());
    }

    public function testHandlerDisablesMaintenanceMode(): void
    {
        // First enable maintenance
        $enableCommand = new UpdateSettingsCommand(
            instanceName: 'Endurance Labs',
            maintenanceMode: true,
            maintenanceMessage: 'Maintenance active',
        );
        ($this->handler)($enableCommand);

        // Then disable it
        $disableCommand = new UpdateSettingsCommand(
            instanceName: 'Endurance Labs',
            maintenanceMode: false,
        );
        ($this->handler)($disableCommand);

        $settings = $this->repository->getInstance();
        $maintenanceMode = $settings->getMaintenanceMode();

        self::assertFalse($maintenanceMode->isEnabled());
        self::assertNull($maintenanceMode->getMessage());
    }

    public function testHandlerUsesDefaultMessageWhenMaintenanceEnabledWithoutMessage(): void
    {
        $command = new UpdateSettingsCommand(
            instanceName: 'Endurance Labs',
            maintenanceMode: true,
            maintenanceMessage: null,
        );

        ($this->handler)($command);

        $settings = $this->repository->getInstance();
        $maintenanceMode = $settings->getMaintenanceMode();

        self::assertTrue($maintenanceMode->isEnabled());
        self::assertSame('Platform is currently under maintenance', $maintenanceMode->getMessage());
    }

    public function testHandlerDoesNotOverwriteApiKeysWithNull(): void
    {
        // First set API keys
        $setupCommand = new UpdateSettingsCommand(
            instanceName: 'Endurance Labs',
            bitlyApiKey: 'original_bitly_key',
            brevoApiKey: 'original_brevo_key',
        );
        ($this->handler)($setupCommand);

        // Then update without providing API keys (null)
        $updateCommand = new UpdateSettingsCommand(
            instanceName: 'Updated Platform',
            bitlyApiKey: null,
            brevoApiKey: null,
        );
        ($this->handler)($updateCommand);

        $settings = $this->repository->getInstance();

        // API keys should still be present
        self::assertSame('original_bitly_key', $settings->getBitlyApiKey());
        self::assertSame('original_brevo_key', $settings->getBrevoApiKey());
    }

    public function testHandlerDoesNotOverwriteApiKeysWithEmptyString(): void
    {
        // First set API keys
        $setupCommand = new UpdateSettingsCommand(
            instanceName: 'Endurance Labs',
            bitlyApiKey: 'original_bitly_key',
            brevoApiKey: 'original_brevo_key',
        );
        ($this->handler)($setupCommand);

        // Then update with empty strings
        $updateCommand = new UpdateSettingsCommand(
            instanceName: 'Updated Platform',
            bitlyApiKey: '',
            brevoApiKey: '',
        );
        ($this->handler)($updateCommand);

        $settings = $this->repository->getInstance();

        // API keys should still be present
        self::assertSame('original_bitly_key', $settings->getBitlyApiKey());
        self::assertSame('original_brevo_key', $settings->getBrevoApiKey());
    }

    public function testHandlerUpdatesAllFieldsAtOnce(): void
    {
        $command = new UpdateSettingsCommand(
            instanceName: 'Complete Platform Setup',
            instanceUrl: 'https://complete.example.com',
            instanceLogo: '/logo.png',
            bitlyApiKey: 'complete_bitly_key',
            brevoApiKey: 'complete_brevo_key',
            maintenanceMode: true,
            maintenanceMessage: 'Full update test',
        );

        ($this->handler)($command);

        $settings = $this->repository->getInstance();

        self::assertSame('Complete Platform Setup', $settings->getInstanceName()->toString());
        self::assertSame('https://complete.example.com', $settings->getInstanceUrl());
        self::assertSame('/logo.png', $settings->getInstanceLogo());
        self::assertSame('complete_bitly_key', $settings->getBitlyApiKey());
        self::assertSame('complete_brevo_key', $settings->getBrevoApiKey());
        self::assertTrue($settings->getMaintenanceMode()->isEnabled());
        self::assertSame('Full update test', $settings->getMaintenanceMode()->getMessage());
    }
}
