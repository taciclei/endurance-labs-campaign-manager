<?php

declare(strict_types=1);

namespace App\Settings\Infrastructure\ApiPlatform\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Settings\Domain\Model\Settings;
use App\Settings\Domain\Repository\SettingsRepositoryInterface;

/**
 * State Provider for Settings GET operations.
 *
 * Retrieves the singleton Settings entity and validates that the requested ID
 * matches the singleton Settings ID. Returns null (404) if mismatch.
 *
 * @implements ProviderInterface<Settings>
 */
final readonly class SettingsProvider implements ProviderInterface
{
    public function __construct(
        private SettingsRepositoryInterface $settingsRepository
    ) {
    }

    /**
     * Provide Settings for GET operations.
     *
     * For single-item operations (GET), validates that the requested ID
     * matches the singleton Settings instance ID. Returns null (404) if mismatch.
     *
     * @param array<string, mixed> $uriVariables
     * @param array<string, mixed> $context
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?Settings
    {
        // Get singleton Settings instance
        $settings = $this->settingsRepository->getInstance();

        // For single item operations (Get), validate the requested ID
        if (isset($uriVariables['id'])) {
            // Settings is a singleton - only the actual Settings ID is valid
            if ($settings->getId() !== (int) $uriVariables['id']) {
                return null; // Return null to trigger 404
            }
        }

        return $settings;
    }
}
