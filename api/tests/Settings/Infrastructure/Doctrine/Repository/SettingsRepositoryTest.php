<?php

declare(strict_types=1);

namespace App\Tests\Settings\Infrastructure\Doctrine\Repository;

use App\Settings\Domain\Model\Settings;
use App\Settings\Domain\Model\ValueObject\InstanceName;
use App\Settings\Domain\Model\ValueObject\MaintenanceMode;
use App\Settings\Infrastructure\Doctrine\Repository\SettingsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Integration tests for SettingsRepository.
 */
final class SettingsRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private SettingsRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $kernel = self::bootKernel();
        $this->entityManager = $kernel->getContainer()->get('doctrine.orm.entity_manager');
        $this->repository = $this->entityManager->getRepository(Settings::class);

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

    public function testGetInstanceCreatesSettingsIfNoneExist(): void
    {
        $settings = $this->repository->getInstance();

        self::assertInstanceOf(Settings::class, $settings);
        self::assertNotNull($settings->getId());
        self::assertSame('Endurance Labs Campaign Manager', $settings->getInstanceName()->toString());
    }

    public function testGetInstanceReturnsSameInstanceOnMultipleCalls(): void
    {
        $settings1 = $this->repository->getInstance();
        $settings2 = $this->repository->getInstance();

        self::assertSame($settings1->getId(), $settings2->getId());
    }

    public function testSaveUpdatesSettings(): void
    {
        $settings = $this->repository->getInstance();
        $newName = InstanceName::fromString('Custom Platform Name');

        $settings->setInstanceName($newName);
        $this->repository->save($settings);

        // Clear entity manager to force reload from database
        $this->entityManager->clear();

        $reloadedSettings = $this->repository->getInstance();
        self::assertSame('Custom Platform Name', $reloadedSettings->getInstanceName()->toString());
    }

    public function testSaveUpdatesBitlyApiKey(): void
    {
        $settings = $this->repository->getInstance();

        $settings->setBitlyApiKey('test_bitly_key_123');
        $this->repository->save($settings);

        $this->entityManager->clear();

        $reloadedSettings = $this->repository->getInstance();
        self::assertTrue($reloadedSettings->hasBitlyApiKey());
        self::assertSame('test_bitly_key_123', $reloadedSettings->getBitlyApiKey());
    }

    public function testSaveUpdatesBrevoApiKey(): void
    {
        $settings = $this->repository->getInstance();

        $settings->setBrevoApiKey('test_brevo_key_456');
        $this->repository->save($settings);

        $this->entityManager->clear();

        $reloadedSettings = $this->repository->getInstance();
        self::assertTrue($reloadedSettings->hasBrevoApiKey());
        self::assertSame('test_brevo_key_456', $reloadedSettings->getBrevoApiKey());
    }

    public function testSaveUpdatesMaintenanceMode(): void
    {
        $settings = $this->repository->getInstance();

        $settings->enableMaintenance('Platform is under maintenance');
        $this->repository->save($settings);

        $this->entityManager->clear();

        $reloadedSettings = $this->repository->getInstance();
        $maintenanceMode = $reloadedSettings->getMaintenanceMode();

        self::assertTrue($maintenanceMode->isEnabled());
        self::assertSame('Platform is under maintenance', $maintenanceMode->getMessage());
    }

    public function testEnableAndDisableMaintenance(): void
    {
        $settings = $this->repository->getInstance();

        // Enable maintenance
        $settings->enableMaintenance('Scheduled maintenance');
        $this->repository->save($settings);
        $this->entityManager->clear();

        $reloadedSettings1 = $this->repository->getInstance();
        self::assertTrue($reloadedSettings1->getMaintenanceMode()->isEnabled());

        // Disable maintenance
        $reloadedSettings1->disableMaintenance();
        $this->repository->save($reloadedSettings1);
        $this->entityManager->clear();

        $reloadedSettings2 = $this->repository->getInstance();
        self::assertFalse($reloadedSettings2->getMaintenanceMode()->isEnabled());
        self::assertNull($reloadedSettings2->getMaintenanceMode()->getMessage());
    }

    public function testSaveUpdatesInstanceUrl(): void
    {
        $settings = $this->repository->getInstance();

        $settings->setInstanceUrl('https://campaign-manager.example.com');
        $this->repository->save($settings);

        $this->entityManager->clear();

        $reloadedSettings = $this->repository->getInstance();
        self::assertSame('https://campaign-manager.example.com', $reloadedSettings->getInstanceUrl());
    }

    public function testSaveUpdatesInstanceLogo(): void
    {
        $settings = $this->repository->getInstance();

        $settings->setInstanceLogo('/uploads/logo.png');
        $this->repository->save($settings);

        $this->entityManager->clear();

        $reloadedSettings = $this->repository->getInstance();
        self::assertSame('/uploads/logo.png', $reloadedSettings->getInstanceLogo());
    }

    public function testTimestampsAreUpdatedOnSave(): void
    {
        $settings = $this->repository->getInstance();
        $initialUpdatedAt = $settings->getUpdatedAt();

        sleep(1); // Ensure time difference

        $settings->setInstanceName(InstanceName::fromString('Updated Name'));
        $this->repository->save($settings);

        self::assertGreaterThan($initialUpdatedAt, $settings->getUpdatedAt());
    }
}
