<?php

declare(strict_types=1);

namespace App\Settings\Domain\Model;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Put;
use App\Settings\Domain\Model\ValueObject\InstanceName;
use App\Settings\Domain\Model\ValueObject\MaintenanceMode;
use App\Settings\Infrastructure\ApiPlatform\Processor\UpdateSettingsProcessor;
use App\Settings\Infrastructure\ApiPlatform\Provider\SettingsProvider;
use App\Shared\Domain\Model\TimestampableTrait;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Serializer\Annotation\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Settings Domain Model (Singleton).
 *
 * Represents the global platform configuration.
 *
 * **Pragmatic DDD Compromise**: #[ApiResource] on Domain entity.
 * Pattern C (DTO in Infrastructure/Sylius/Resource) was incompatible with PUT/POST/DELETE operations.
 * Migrated to Pattern A for full CRUD support while maintaining domain logic purity.
 *
 * Only ONE instance should exist in the database.
 */
#[ApiResource(
    shortName: 'Settings',
    operations: [
        new Get(
            uriTemplate: '/admin/settings/{id}{._format}',
            provider: SettingsProvider::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
        new Put(
            uriTemplate: '/admin/settings/{id}{._format}',
            provider: SettingsProvider::class,
            processor: UpdateSettingsProcessor::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            input: false, // Bypass API Platform input handling completely
        ),
        new Patch(
            uriTemplate: '/admin/settings/{id}{._format}',
            provider: SettingsProvider::class,
            processor: UpdateSettingsProcessor::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            input: false, // Bypass API Platform input handling for partial updates
        ),
    ],
    normalizationContext: [
        'groups' => ['Settings:read'],
        'skip_null_values' => true,
    ],
    denormalizationContext: [
        'groups' => ['Settings:write'],
    ],
)]
class Settings implements SettingsInterface
{
    use TimestampableTrait;

    /**
     * Unique identifier (should always be 1 for singleton).
     */
    #[ApiProperty(identifier: true)]
    #[Groups(['Settings:read'])]
    private ?int $id = null;

    /**
     * Platform instance name (stored as string, exposed as InstanceName VO).
     * Validation handled by InstanceName Value Object and UpdateSettingsHandler.
     */
    private string $instanceName;

    /**
     * Platform instance URL.
     */
    private ?string $instanceUrl = null;

    /**
     * Platform instance logo path/URL.
     */
    private ?string $instanceLogo = null;

    /**
     * Bitly API key (encrypted at persistence layer).
     * Write-only field - never exposed in read responses for security.
     */
    private ?string $bitlyApiKey = null;

    /**
     * Brevo API key (encrypted at persistence layer).
     * Write-only field - never exposed in read responses for security.
     */
    private ?string $brevoApiKey = null;

    /**
     * Maintenance mode enabled flag (exposed as MaintenanceMode VO).
     */
    private bool $maintenanceEnabled = false;

    /**
     * Maintenance mode message (exposed as MaintenanceMode VO).
     */
    private ?string $maintenanceMessage = null;

    /**
     * Constructor (public for API Platform deserialization).
     *
     * Note: Public visibility required by API Platform serializer.
     * Prefer using Settings::create() factory method for domain logic.
     */
    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * Create Settings singleton with default values.
     */
    public static function create(InstanceName $instanceName): self
    {
        $settings = new self();
        $settings->instanceName = $instanceName->toString();
        $settings->maintenanceEnabled = false;
        $settings->maintenanceMessage = null;

        return $settings;
    }

    /**
     * Get the unique identifier.
     */
    #[Groups(['Settings:read'])]
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getInstanceName(): InstanceName
    {
        return InstanceName::fromString($this->instanceName);
    }

    public function setInstanceName(InstanceName $instanceName): void
    {
        $this->instanceName = $instanceName->toString();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getInstanceUrl(): ?string
    {
        return $this->instanceUrl;
    }

    public function setInstanceUrl(?string $instanceUrl): void
    {
        $this->instanceUrl = $instanceUrl;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getInstanceLogo(): ?string
    {
        return $this->instanceLogo;
    }

    public function setInstanceLogo(?string $instanceLogo): void
    {
        $this->instanceLogo = $instanceLogo;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getBitlyApiKey(): ?string
    {
        return $this->bitlyApiKey;
    }

    public function setBitlyApiKey(?string $bitlyApiKey): void
    {
        $this->bitlyApiKey = $bitlyApiKey;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function hasBitlyApiKey(): bool
    {
        return $this->bitlyApiKey !== null && $this->bitlyApiKey !== '';
    }

    public function getBrevoApiKey(): ?string
    {
        return $this->brevoApiKey;
    }

    public function setBrevoApiKey(?string $brevoApiKey): void
    {
        $this->brevoApiKey = $brevoApiKey;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function hasBrevoApiKey(): bool
    {
        return $this->brevoApiKey !== null && $this->brevoApiKey !== '';
    }

    public function getMaintenanceMode(): MaintenanceMode
    {
        if ($this->maintenanceEnabled) {
            return MaintenanceMode::enabled($this->maintenanceMessage ?? 'Platform is under maintenance');
        }

        return MaintenanceMode::disabled();
    }

    public function setMaintenanceMode(MaintenanceMode $maintenanceMode): void
    {
        $this->maintenanceEnabled = $maintenanceMode->isEnabled();
        $this->maintenanceMessage = $maintenanceMode->getMessage();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function enableMaintenance(string $message): void
    {
        $this->maintenanceEnabled = true;
        $this->maintenanceMessage = $message;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function disableMaintenance(): void
    {
        $this->maintenanceEnabled = false;
        $this->maintenanceMessage = null;
        $this->updatedAt = new \DateTimeImmutable();
    }

    // ========================================
    // API Serialization Helpers
    // ========================================

    /**
     * For API serialization: get instance name as string.
     * Maps to JSON key "instanceName".
     */
    #[Groups(['Settings:read', 'Settings:write'])]
    #[SerializedName('instanceName')]
    public function getApiInstanceName(): string
    {
        return $this->instanceName;
    }

    /**
     * For API deserialization: set instance name from string.
     */
    #[SerializedName('instanceName')]
    public function setApiInstanceName(string $instanceName): void
    {
        $this->setInstanceName(InstanceName::fromString($instanceName));
    }

    /**
     * For API serialization: get maintenance mode as boolean.
     * Maps to JSON key "maintenanceMode".
     */
    #[Groups(['Settings:read', 'Settings:write'])]
    #[SerializedName('maintenanceMode')]
    public function getApiMaintenanceMode(): bool
    {
        return $this->maintenanceEnabled;
    }

    /**
     * For API deserialization: set maintenance mode from boolean.
     */
    #[SerializedName('maintenanceMode')]
    public function setApiMaintenanceMode(bool $enabled): void
    {
        $this->maintenanceEnabled = $enabled;
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * For API serialization: get maintenance message.
     * Maps to JSON key "maintenanceMessage".
     */
    #[Groups(['Settings:read', 'Settings:write'])]
    #[SerializedName('maintenanceMessage')]
    public function getApiMaintenanceMessage(): ?string
    {
        return $this->maintenanceMessage;
    }

    /**
     * For API deserialization: set maintenance message.
     */
    #[SerializedName('maintenanceMessage')]
    public function setApiMaintenanceMessage(?string $message): void
    {
        $this->maintenanceMessage = $message;
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * For API serialization: indicator if Bitly API key is configured.
     * Maps to JSON key "hasBitlyApiKey".
     */
    #[Groups(['Settings:read'])]
    #[SerializedName('hasBitlyApiKey')]
    public function getApiHasBitlyApiKey(): bool
    {
        return $this->hasBitlyApiKey();
    }

    /**
     * For API serialization: indicator if Brevo API key is configured.
     * Maps to JSON key "hasBrevoApiKey".
     */
    #[Groups(['Settings:read'])]
    #[SerializedName('hasBrevoApiKey')]
    public function getApiHasBrevoApiKey(): bool
    {
        return $this->hasBrevoApiKey();
    }
}
