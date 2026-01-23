<?php

declare(strict_types=1);

namespace App\Settings\Application\Command\UpdateSettings;

/**
 * Command to update Settings configuration.
 *
 * This command is dispatched when an admin wants to update global platform settings.
 */
final readonly class UpdateSettingsCommand
{
    public function __construct(
        public string $instanceName,
        public ?string $instanceUrl = null,
        public ?string $instanceLogo = null,
        public ?string $bitlyApiKey = null,
        public ?string $brevoApiKey = null,
        public bool $maintenanceMode = false,
        public ?string $maintenanceMessage = null,
    ) {
    }
}
