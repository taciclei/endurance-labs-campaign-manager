<?php

declare(strict_types=1);

namespace App\Settings\Application\Command\UpdateSettings;

use App\Settings\Domain\Model\ValueObject\InstanceName;
use App\Settings\Domain\Model\ValueObject\MaintenanceMode;
use App\Settings\Domain\Repository\SettingsRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Handler for UpdateSettingsCommand.
 *
 * Updates the singleton Settings entity with new configuration values.
 */
final readonly class UpdateSettingsHandler
{
    public function __construct(
        private SettingsRepositoryInterface $settingsRepository,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * Handle the UpdateSettingsCommand.
     */
    public function __invoke(UpdateSettingsCommand $command): void
    {
        // Get singleton Settings instance
        $settings = $this->settingsRepository->getInstance();

        $this->logger->info('Updating global settings', [
            'instance_name' => $command->instanceName,
            'maintenance_mode' => $command->maintenanceMode,
        ]);

        // Update instance identity
        $settings->setInstanceName(InstanceName::fromString($command->instanceName));
        $settings->setInstanceUrl($command->instanceUrl);
        $settings->setInstanceLogo($command->instanceLogo);

        // Update API keys (only if provided - don't overwrite with null)
        if ($command->bitlyApiKey !== null && $command->bitlyApiKey !== '') {
            $settings->setBitlyApiKey($command->bitlyApiKey);
        }

        if ($command->brevoApiKey !== null && $command->brevoApiKey !== '') {
            $settings->setBrevoApiKey($command->brevoApiKey);
        }

        // Update maintenance mode
        $maintenanceMode = $command->maintenanceMode
            ? MaintenanceMode::enabled($command->maintenanceMessage ?? 'Platform is currently under maintenance')
            : MaintenanceMode::disabled();

        $settings->setMaintenanceMode($maintenanceMode);

        // Persist changes
        $this->settingsRepository->save($settings);

        $this->logger->info('Global settings updated successfully', [
            'instance_name' => $settings->getInstanceName()->toString(),
            'has_bitly_key' => $settings->hasBitlyApiKey(),
            'has_brevo_key' => $settings->hasBrevoApiKey(),
            'maintenance_enabled' => $settings->getMaintenanceMode()->isEnabled(),
        ]);
    }
}
