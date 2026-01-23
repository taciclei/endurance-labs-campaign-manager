<?php

declare(strict_types=1);

namespace App\Settings\Domain\Model;

use App\Settings\Domain\Model\ValueObject\InstanceName;
use App\Settings\Domain\Model\ValueObject\MaintenanceMode;
use Sylius\Component\Resource\Model\ResourceInterface;
use Sylius\Component\Resource\Model\TimestampableInterface;

/**
 * Settings Interface (Singleton configuration entity).
 *
 * Represents the global platform configuration.
 * Only ONE instance should exist in the database.
 */
interface SettingsInterface extends ResourceInterface, TimestampableInterface
{
    /**
     * Get the instance name.
     */
    public function getInstanceName(): InstanceName;

    /**
     * Set the instance name.
     */
    public function setInstanceName(InstanceName $instanceName): void;

    /**
     * Get the instance URL.
     */
    public function getInstanceUrl(): ?string;

    /**
     * Set the instance URL.
     */
    public function setInstanceUrl(?string $instanceUrl): void;

    /**
     * Get the instance logo path/URL.
     */
    public function getInstanceLogo(): ?string;

    /**
     * Set the instance logo path/URL.
     */
    public function setInstanceLogo(?string $instanceLogo): void;

    /**
     * Get the Bitly API key.
     */
    public function getBitlyApiKey(): ?string;

    /**
     * Set the Bitly API key.
     */
    public function setBitlyApiKey(?string $bitlyApiKey): void;

    /**
     * Check if Bitly API key is configured.
     */
    public function hasBitlyApiKey(): bool;

    /**
     * Get the Brevo API key.
     */
    public function getBrevoApiKey(): ?string;

    /**
     * Set the Brevo API key.
     */
    public function setBrevoApiKey(?string $brevoApiKey): void;

    /**
     * Check if Brevo API key is configured.
     */
    public function hasBrevoApiKey(): bool;

    /**
     * Get the maintenance mode configuration.
     */
    public function getMaintenanceMode(): MaintenanceMode;

    /**
     * Set the maintenance mode configuration.
     */
    public function setMaintenanceMode(MaintenanceMode $maintenanceMode): void;

    /**
     * Enable maintenance mode with a message.
     */
    public function enableMaintenance(string $message): void;

    /**
     * Disable maintenance mode.
     */
    public function disableMaintenance(): void;
}
