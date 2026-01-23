<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Model;

use App\Shared\Domain\Model\TimestampableTrait;
use App\Tenant\Domain\Model\ValueObject\Email;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * User Domain Model.
 *
 * Implements Symfony UserInterface for authentication (OIDC).
 *
 * **API Platform Integration**: This entity is NOT directly exposed as an API resource
 * due to conflicts between Symfony Security UserInterface and API Platform serialization.
 * Instead, use UserDTO (Infrastructure/ApiPlatform/Dto/UserDto.php) for REST API operations.
 *
 * @see \App\Tenant\Infrastructure\ApiPlatform\Dto\UserDto
 * @see \App\Tenant\Infrastructure\ApiPlatform\Provider\UserStateProvider
 * @see \App\Tenant\Infrastructure\ApiPlatform\Processor\UserStateProcessor
 */
#[ORM\Entity]
#[ORM\Table(name: 'users')]
#[ORM\HasLifecycleCallbacks]
class User implements UserInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\Column(type: Types::INTEGER)]
    #[Groups(['User:read', 'User:read:me', 'Company:read'])]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 255, unique: true)]
    #[Groups(['User:read', 'User:write', 'User:read:me', 'Company:read'])]
    #[Assert\NotBlank(message: 'Email is required')]
    #[Assert\Email(message: 'Invalid email address')]
    private string $email;

    #[ORM\Column(type: Types::STRING, length: 255)]
    #[Groups(['User:read', 'User:write', 'User:read:me', 'Company:read'])]
    #[Assert\NotBlank(message: 'First name is required')]
    #[Assert\Length(min: 2, max: 255, minMessage: 'First name must be at least {{ limit }} characters', maxMessage: 'First name cannot exceed {{ limit }} characters')]
    private string $firstName;

    #[ORM\Column(type: Types::STRING, length: 255)]
    #[Groups(['User:read', 'User:write', 'User:read:me', 'Company:read'])]
    #[Assert\NotBlank(message: 'Last name is required')]
    #[Assert\Length(min: 2, max: 255, minMessage: 'Last name must be at least {{ limit }} characters', maxMessage: 'Last name cannot exceed {{ limit }} characters')]
    private string $lastName;

    #[ORM\ManyToOne(targetEntity: Company::class, inversedBy: 'users')]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['User:read', 'User:write', 'User:read:me'])]
    private ?CompanyInterface $company = null;

    /**
     * @var array<string>
     */
    #[ORM\Column(type: Types::JSON)]
    #[Groups(['User:read', 'User:write'])]
    private array $roles = [];

    #[ORM\Column(type: Types::BOOLEAN)]
    #[Groups(['User:read', 'User:write'])]
    private bool $active = true;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->roles = []; // Roles will be set via setRoles() or factory; getRoles() adds ROLE_USER automatically
    }

    /**
     * Factory method for inviting a new user.
     */
    public static function invite(
        Email $email,
        string $firstName,
        string $lastName,
        CompanyInterface $company,
        array $roles = []
    ): self {
        $user = new self();
        $user->email = $email->toString();
        $user->firstName = $firstName;
        $user->lastName = $lastName;
        $user->company = $company;
        $user->roles = array_unique(array_merge(['ROLE_USER'], $roles));
        $user->active = false; // User must activate on first login

        return $user;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        // Validate email through Value Object
        $emailVO = Email::fromString($email);
        $this->email = $emailVO->toString();
        $this->updateTimestamps();
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): void
    {
        $this->firstName = $firstName;
        $this->updateTimestamps();
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): void
    {
        $this->lastName = $lastName;
        $this->updateTimestamps();
    }

    #[Groups(['User:read', 'User:read:me', 'Company:read'])]
    public function getFullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }

    public function getCompany(): ?CompanyInterface
    {
        return $this->company;
    }

    public function setCompany(?CompanyInterface $company): void
    {
        $this->company = $company;
        $this->updateTimestamps();
    }

    /**
     * @return array<string>
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // Ensure every user has at least ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param array<string> $roles
     */
    public function setRoles(array $roles): void
    {
        $this->roles = $roles;
        $this->updateTimestamps();
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
        $this->updateTimestamps();
    }

    public function activate(): void
    {
        if ($this->active) {
            return;
        }

        $this->active = true;
        $this->updateTimestamps();
    }

    public function deactivate(): void
    {
        if (!$this->active) {
            return;
        }

        $this->active = false;
        $this->updateTimestamps();
    }

    public function grantRole(string $role): void
    {
        if (!in_array($role, $this->roles, true)) {
            $this->roles[] = $role;
            $this->updateTimestamps();
        }
    }

    public function revokeRole(string $role): void
    {
        $this->roles = array_values(array_filter(
            $this->roles,
            fn(string $r) => $r !== $role
        ));
        $this->updateTimestamps();
    }

    #[Groups(['User:read'])]
    public function isSuperAdmin(): bool
    {
        return in_array('ROLE_SUPER_ADMIN', $this->getRoles(), true)
            || in_array('OIDC_SUPER_ADMIN', $this->getRoles(), true);
    }

    // Symfony UserInterface methods
    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function eraseCredentials(): void
    {
        // No password stored (OIDC authentication)
    }

    // TimestampableTrait provides getCreatedAt(), setCreatedAt(), getUpdatedAt(), setUpdatedAt()
}
