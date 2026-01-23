<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\ApiPlatform\Dto;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Tenant\Domain\Model\User;
use App\Tenant\Domain\Model\CompanyInterface;
use App\Tenant\Infrastructure\ApiPlatform\Processor\UserStateProcessor;
use App\Tenant\Infrastructure\ApiPlatform\Provider\UserStateProvider;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * UserDTO for API Platform.
 *
 * Separate DTO to avoid conflict between Symfony Security UserInterface
 * and API Platform resource serialization.
 *
 * The User domain entity implements UserInterface for authentication,
 * while this DTO is used exclusively for REST API operations.
 */
#[ApiResource(
    shortName: 'TenantUser',
    operations: [
        new GetCollection(
            uriTemplate: '/admin/users{._format}',
            provider: UserStateProvider::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            paginationClientItemsPerPage: true,
        ),
        new Get(
            uriTemplate: '/admin/users/{id}{._format}',
            provider: UserStateProvider::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
        new Post(
            uriTemplate: '/admin/users{._format}',
            processor: UserStateProcessor::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
        new Put(
            uriTemplate: '/admin/users/{id}{._format}',
            provider: UserStateProvider::class,
            processor: UserStateProcessor::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
        new Patch(
            uriTemplate: '/admin/users/{id}{._format}',
            provider: UserStateProvider::class,
            processor: UserStateProcessor::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
        new Delete(
            uriTemplate: '/admin/users/{id}{._format}',
            provider: UserStateProvider::class,
            processor: UserStateProcessor::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
    ],
    normalizationContext: [
        'groups' => ['User:read'],
        'skip_null_values' => true,
    ],
    denormalizationContext: [
        'groups' => ['User:write'],
    ],
)]
class UserDto
{
    #[ApiProperty(identifier: true)]
    #[Groups(['User:read', 'User:read:me', 'Company:read'])]
    public ?int $id = null;

    #[Groups(['User:read'])]
    public ?\DateTimeImmutable $createdAt = null;

    #[Groups(['User:read'])]
    public ?\DateTimeImmutable $updatedAt = null;

    #[Groups(['User:read', 'User:write', 'User:read:me', 'Company:read'])]
    #[Assert\NotBlank(message: 'Email is required')]
    #[Assert\Email(message: 'Invalid email address')]
    public string $email = '';

    #[Groups(['User:read', 'User:write', 'User:read:me', 'Company:read'])]
    #[Assert\NotBlank(message: 'First name is required')]
    #[Assert\Length(min: 2, max: 255)]
    public string $firstName = '';

    #[Groups(['User:read', 'User:write', 'User:read:me', 'Company:read'])]
    #[Assert\NotBlank(message: 'Last name is required')]
    #[Assert\Length(min: 2, max: 255)]
    public string $lastName = '';

    #[Groups(['User:read', 'User:write', 'User:read:me'])]
    public ?string $company = null;

    /**
     * @var array<string>
     */
    #[Groups(['User:read', 'User:write'])]
    public array $roles = [];

    #[Groups(['User:read', 'User:write'])]
    public bool $active = true;

    #[Groups(['User:read', 'User:read:me', 'Company:read'])]
    public string $fullName = '';

    #[Groups(['User:read'])]
    public bool $isSuperAdmin = false;
}
