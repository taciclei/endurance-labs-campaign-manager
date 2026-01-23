<?php

declare(strict_types=1);

namespace App\Settings\Infrastructure\ApiPlatform\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Settings\Application\Command\UpdateSettings\UpdateSettingsCommand;
use App\Settings\Application\Command\UpdateSettings\UpdateSettingsHandler;
use App\Settings\Domain\Model\Settings;
use App\Settings\Domain\Repository\SettingsRepositoryInterface;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;

/**
 * State Processor for updating Settings via API.
 *
 * Delegates to UpdateSettingsHandler (Application Layer) to perform the actual update.
 *
 * @implements ProcessorInterface<Settings>
 */
final readonly class UpdateSettingsProcessor implements ProcessorInterface
{
    public function __construct(
        private UpdateSettingsHandler $updateSettingsHandler,
        private SettingsRepositoryInterface $settingsRepository,
    ) {
    }

    /**
     * Process the Settings update request.
     *
     * With deserialize: false, $data contains the existing Settings entity from provider,
     * and request data is in $context['request']->getContent().
     *
     * @param Settings $data The existing Settings entity from provider
     * @param Operation $operation The API Platform operation
     * @param array<string, mixed> $uriVariables URI variables (e.g., ID)
     * @param array<string, mixed> $context Request context
     *
     * @return Settings Updated Settings entity
     */
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = []
    ): Settings {
        // Get existing Settings entity (from provider)
        $settings = $this->settingsRepository->getInstance();

        // Parse request JSON
        $request = $context['request'] ?? null;
        if (!$request) {
            throw new \RuntimeException('Request not found in context');
        }

        $requestData = json_decode($request->getContent(), true);
        if (!is_array($requestData)) {
            throw new \RuntimeException('Invalid JSON in request');
        }

        // Build command with partial data (use existing values for missing fields)
        try {
            $command = new UpdateSettingsCommand(
                instanceName: $requestData['instanceName'] ?? $settings->getInstanceName()->toString(),
                instanceUrl: $requestData['instanceUrl'] ?? $settings->getInstanceUrl(),
                instanceLogo: $requestData['instanceLogo'] ?? $settings->getInstanceLogo(),
                bitlyApiKey: $requestData['bitlyApiKey'] ?? null,
                brevoApiKey: $requestData['brevoApiKey'] ?? null,
                maintenanceMode: $requestData['maintenanceMode'] ?? $settings->getMaintenanceMode()->isEnabled(),
                maintenanceMessage: $requestData['maintenanceMessage'] ?? $settings->getMaintenanceMode()->getMessage(),
            );

            // Delegate to Command Handler
            ($this->updateSettingsHandler)($command);
        } catch (\InvalidArgumentException $e) {
            // Convert Domain validation error to API Platform validation error
            $violations = new ConstraintViolationList([
                new ConstraintViolation(
                    $e->getMessage(),
                    null,
                    [],
                    $data,
                    'instanceName',
                    $requestData['instanceName'] ?? null
                ),
            ]);
            throw new ValidationException($violations);
        }

        // Return updated Settings entity
        return $this->settingsRepository->getInstance();
    }
}
