<?php

declare(strict_types=1);

namespace App\Settings\Infrastructure\Sylius\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Put;
use App\Settings\Domain\Model\Settings;
use App\Settings\Infrastructure\ApiPlatform\Processor\UpdateSettingsProcessor;
use App\Settings\Infrastructure\ApiPlatform\Provider\SettingsProvider;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * API Platform Resource for Settings (Infrastructure layer).
 *
 * Exposes Settings entity as a REST API resource.
 * Singleton pattern: always returns/updates the same instance (ID=1).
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
            processor: UpdateSettingsProcessor::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            read: false,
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
class SettingsResource
{
    #[ApiProperty(identifier: true)]
    #[Groups(['Settings:read'])]
    public ?int $id = null;

    #[Groups(['Settings:read', 'Settings:write'])]
    #[Assert\NotBlank(message: 'Instance name is required')]
    #[Assert\Length(min: 2, max: 255)]
    public string $instanceName = 'Endurance Labs Campaign Manager';

    #[Groups(['Settings:read', 'Settings:write'])]
    public ?string $instanceUrl = null;

    #[Groups(['Settings:read', 'Settings:write'])]
    public ?string $instanceLogo = null;

    /**
     * Write-only field for Bitly API key.
     * Never exposed in read responses for security.
     */
    #[Groups(['Settings:write'])]
    public ?string $bitlyApiKey = null;

    /**
     * Read-only boolean indicating if Bitly key is configured.
     */
    #[Groups(['Settings:read'])]
    public bool $hasBitlyApiKey = false;

    /**
     * Write-only field for Brevo API key.
     * Never exposed in read responses for security.
     */
    #[Groups(['Settings:write'])]
    public ?string $brevoApiKey = null;

    /**
     * Read-only boolean indicating if Brevo key is configured.
     */
    #[Groups(['Settings:read'])]
    public bool $hasBrevoApiKey = false;

    #[Groups(['Settings:read', 'Settings:write'])]
    public bool $maintenanceMode = false;

    #[Groups(['Settings:read', 'Settings:write'])]
    public ?string $maintenanceMessage = null;

    #[Groups(['Settings:read'])]
    public ?\DateTimeImmutable $createdAt = null;

    #[Groups(['Settings:read'])]
    public ?\DateTimeImmutable $updatedAt = null;
}
