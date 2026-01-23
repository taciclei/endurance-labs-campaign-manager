<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Model;

use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Tenant\Domain\Model\ValueObject\CompanyName;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use App\Shared\Domain\Model\TimestampableTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Company Domain Model (Tenant).
 *
 * Implements Sylius ResourceInterface for resource management.
 *
 * **Pragmatic DDD Compromise**: #[ApiResource] on entity (not separate Resource class).
 * API Platform's IRI generation is incompatible with empty Resource configuration classes
 * when using custom processors. Domain logic remains pure; only API metadata annotations here.
 */
#[ApiResource(
    shortName: 'Company',
    operations: [
        new GetCollection(
            uriTemplate: '/admin/companies{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            paginationClientItemsPerPage: true,
        ),
        new Get(
            uriTemplate: '/admin/companies/{id}{._format}',
            provider: \App\Tenant\Infrastructure\ApiPlatform\Provider\CompanyItemProvider::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
        new Post(
            uriTemplate: '/admin/companies{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            validate: true,
        ),
        new Put(
            uriTemplate: '/admin/companies/{id}{._format}',
            provider: \App\Tenant\Infrastructure\ApiPlatform\Provider\CompanyItemProvider::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            validate: true,
        ),
        new Patch(
            uriTemplate: '/admin/companies/{id}{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            validate: true,
        ),
        new Delete(
            uriTemplate: '/admin/companies/{id}{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
    ],
    normalizationContext: [
        'groups' => ['Company:read:admin'],
        'skip_null_values' => true,
    ],
    denormalizationContext: [
        'groups' => ['Company:write:admin'],
    ],
    mercure: true,
)]
#[ApiResource(
    shortName: 'Company',
    operations: [
        new GetCollection(
            uriTemplate: '/companies{._format}',
            security: 'is_granted("OIDC_USER")',
            paginationClientItemsPerPage: true,
        ),
        new Get(
            uriTemplate: '/companies/{id}{._format}',
            security: 'is_granted("OIDC_USER")',
        ),
    ],
    normalizationContext: [
        'groups' => ['Company:read'],
        'skip_null_values' => true,
    ],
)]
#[ApiFilter(SearchFilter::class, properties: [
    'name' => 'partial',
    'city' => 'partial',
])]
#[ApiFilter(OrderFilter::class, properties: ['name', 'createdAt'])]
#[ORM\Entity]
#[ORM\Table(name: 'companies')]
#[ORM\HasLifecycleCallbacks]
class Company implements CompanyInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\Column(type: Types::INTEGER)]
    #[Groups(['Company:read', 'Company:read:admin', 'User:read'])]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 255)]
    #[Groups(['Company:read', 'Company:read:admin', 'Company:write', 'Company:write:admin', 'User:read'])]
    #[Assert\NotBlank(message: 'Company name is required')]
    #[Assert\Length(min: 2, max: 255, minMessage: 'Company name must be at least {{ limit }} characters', maxMessage: 'Company name cannot exceed {{ limit }} characters')]
    private string $name;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    #[Groups(['Company:read', 'Company:read:admin', 'Company:write', 'Company:write:admin'])]
    #[Assert\Email(message: 'Invalid email address')]
    private ?string $email = null;

    #[ORM\Column(type: Types::STRING, length: 50, nullable: true)]
    #[Groups(['Company:read', 'Company:read:admin', 'Company:write', 'Company:write:admin'])]
    private ?string $phone = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['Company:read', 'Company:read:admin', 'Company:write', 'Company:write:admin'])]
    private ?string $address = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    #[Groups(['Company:read', 'Company:read:admin', 'Company:write', 'Company:write:admin'])]
    private ?string $city = null;

    #[ORM\Column(type: Types::STRING, length: 20, nullable: true)]
    #[Groups(['Company:read', 'Company:read:admin', 'Company:write', 'Company:write:admin'])]
    private ?string $postalCode = null;

    #[ORM\Column(type: Types::STRING, length: 2, nullable: true)]
    #[Groups(['Company:read', 'Company:read:admin', 'Company:write', 'Company:write:admin'])]
    private ?string $country = null;

    #[ORM\Column(type: Types::BOOLEAN)]
    #[Groups(['Company:read', 'Company:read:admin', 'Company:write', 'Company:write:admin'])]
    private bool $active = true;

    /**
     * @var Collection<int, UserInterface>
     */
    #[ORM\OneToMany(targetEntity: User::class, mappedBy: 'company', cascade: ['persist'], orphanRemoval: true)]
    #[Groups(['Company:read', 'Company:read:admin'])]
    private Collection $users;

    /**
     * @var Collection<int, \App\CampaignManagement\Domain\Model\CampaignInterface>
     */
    #[ORM\OneToMany(targetEntity: \App\CampaignManagement\Domain\Model\Campaign::class, mappedBy: 'company', cascade: ['persist'], orphanRemoval: true)]
    #[Groups(['Company:read', 'Company:read:admin'])]
    private Collection $campaigns;

    public function __construct()
    {
        // TimestampableTrait handles createdAt and updatedAt automatically
        $this->users = new ArrayCollection();
        $this->campaigns = new ArrayCollection();
    }

    /**
     * Factory method for creating a new company.
     */
    public static function create(
        CompanyName $name,
        ?string $phone = null,
        ?string $address = null,
        ?string $city = null,
        ?string $postalCode = null,
        ?string $country = null
    ): self {
        $company = new self();
        $company->name = $name->toString();
        $company->phone = $phone;
        $company->address = $address;
        $company->city = $city;
        $company->postalCode = $postalCode;
        $company->country = $country;
        $company->active = true;

        return $company;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    #[Groups(['Company:read', 'Company:read:admin'])]
    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        // Temporary: Skip value object validation to debug
        $this->name = $name;
        // TimestampableTrait handles updatedAt automatically via Doctrine lifecycle
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): void
    {
        $this->email = $email;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): void
    {
        $this->phone = $phone;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): void
    {
        $this->address = $address;
    }

    #[Groups(['Company:read', 'Company:read:admin'])]
    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): void
    {
        $this->city = $city;
    }

    public function getPostalCode(): ?string
    {
        return $this->postalCode;
    }

    public function setPostalCode(?string $postalCode): void
    {
        $this->postalCode = $postalCode;
    }

    public function getCountry(): ?string
    {
        return $this->country;
    }

    public function setCountry(?string $country): void
    {
        $this->country = $country;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function activate(): void
    {
        if ($this->active) {
            return;
        }

        $this->active = true;
    }

    public function deactivate(): void
    {
        if (!$this->active) {
            return;
        }

        $this->active = false;

        // Optionally deactivate all users
        foreach ($this->users as $user) {
            $user->deactivate();
        }
    }

    /**
     * @return Collection<int, UserInterface>
     */
    #[Groups(['Company:read', 'Company:read:admin'])]
    public function getUsers(): Collection
    {
        return $this->users;
    }

    public function addUser(UserInterface $user): void
    {
        if (!$this->users->contains($user)) {
            $this->users->add($user);
            $user->setCompany($this);
        }
    }

    public function removeUser(UserInterface $user): void
    {
        if ($this->users->contains($user)) {
            $this->users->removeElement($user);
            $user->setCompany(null);
        }
    }

    /**
     * @return Collection<int, \App\CampaignManagement\Domain\Model\CampaignInterface>
     */
    public function getCampaigns(): Collection
    {
        return $this->campaigns;
    }

    public function addCampaign(\App\CampaignManagement\Domain\Model\CampaignInterface $campaign): void
    {
        if (!$this->campaigns->contains($campaign)) {
            $this->campaigns->add($campaign);
            $campaign->setCompany($this);
        }
    }

    public function removeCampaign(\App\CampaignManagement\Domain\Model\CampaignInterface $campaign): void
    {
        if ($this->campaigns->contains($campaign)) {
            $this->campaigns->removeElement($campaign);
        }
    }

    // TimestampableTrait provides getCreatedAt(), setCreatedAt(), getUpdatedAt(), setUpdatedAt()
}
