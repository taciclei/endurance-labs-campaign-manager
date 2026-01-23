<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Model;

use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\CampaignManagement\Domain\Model\ValueObject\CampaignStatus;
use App\CampaignManagement\Infrastructure\Validator\Constraints\ValidCampaignStatus;
use App\Tenant\Domain\Model\Company;
use App\Tenant\Domain\Model\CompanyInterface;
use Doctrine\Common\Collections\ArrayCollection;
use App\Shared\Domain\Model\TimestampableTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Campaign Domain Model.
 *
 * Represents a marketing campaign with channels and tracking.
 *
 * **Pragmatic DDD Compromise**: #[ApiResource] on entity (not separate Resource class).
 * API Platform's IRI generation is incompatible with empty Resource configuration classes
 * when using custom processors. Domain logic remains pure; only API metadata annotations here.
 */
#[ApiResource(
    shortName: 'Campaign',
    operations: [
        new GetCollection(
            uriTemplate: '/admin/campaigns{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            paginationClientItemsPerPage: true,
        ),
        new Get(
            uriTemplate: '/admin/campaigns/{id}{._format}',
            provider: \App\CampaignManagement\Infrastructure\ApiPlatform\Provider\CampaignItemProvider::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
        new Post(
            uriTemplate: '/admin/campaigns{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            processor: \App\CampaignManagement\Infrastructure\ApiPlatform\Processor\CreateCampaignProcessor::class,
            validate: false,
        ),
        new Put(
            uriTemplate: '/admin/campaigns/{id}{._format}',
            provider: \App\CampaignManagement\Infrastructure\ApiPlatform\Provider\CampaignItemProvider::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            validate: true,
        ),
        new Patch(
            uriTemplate: '/admin/campaigns/{id}{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            validate: true,
        ),
        new Delete(
            uriTemplate: '/admin/campaigns/{id}{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
    ],
    normalizationContext: [
        'groups' => ['Campaign:read:admin'],
        'skip_null_values' => true,
    ],
    denormalizationContext: [
        'groups' => ['Campaign:write:admin'],
    ],
    mercure: true,
)]
#[ApiResource(
    shortName: 'Campaign',
    operations: [
        new GetCollection(
            uriTemplate: '/campaigns{._format}',
            security: 'is_granted("OIDC_USER")',
            paginationClientItemsPerPage: true,
        ),
        new Get(
            uriTemplate: '/campaigns/{id}{._format}',
            security: 'is_granted("OIDC_USER")',
        ),
    ],
    normalizationContext: [
        'groups' => ['Campaign:read'],
        'skip_null_values' => true,
    ],
)]
#[ApiFilter(SearchFilter::class, properties: [
    'name' => 'partial',
    'status' => 'exact',
    'company' => 'exact',
])]
#[ApiFilter(OrderFilter::class, properties: ['name', 'status', 'startDate', 'createdAt'])]
#[ApiFilter(DateFilter::class, properties: ['startDate', 'endDate'])]
#[ORM\Entity]
#[ORM\Table(name: 'campaigns')]
#[ORM\HasLifecycleCallbacks]
class Campaign implements CampaignInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\Column(type: Types::INTEGER)]
    #[Groups(['Campaign:read', 'Campaign:read:admin', 'Company:read'])]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 255)]
    #[Groups(['Campaign:read', 'Campaign:read:admin', 'Campaign:write:admin', 'Company:read', 'Channel:read'])]
    #[Assert\NotBlank(message: 'Campaign name cannot be blank')]
    #[Assert\Length(min: 1, max: 255, minMessage: 'Campaign name must be at least {{ limit }} characters', maxMessage: 'Campaign name cannot exceed {{ limit }} characters')]
    private string $name;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['Campaign:read', 'Campaign:read:admin', 'Campaign:write:admin'])]
    private ?string $description = null;

    #[ORM\Column(type: 'campaign_status', length: 50)]
    #[Groups(['Campaign:read', 'Campaign:read:admin', 'Campaign:write:admin'])]
    #[Assert\NotNull(message: 'Campaign status cannot be null', groups: ['Default'])]
    #[ValidCampaignStatus(groups: ['Default'])]
    private CampaignStatus $status;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    #[Groups(['Campaign:read', 'Campaign:read:admin', 'Campaign:write:admin'])]
    private ?\DateTimeImmutable $startDate = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    #[Groups(['Campaign:read', 'Campaign:read:admin', 'Campaign:write:admin'])]
    private ?\DateTimeImmutable $endDate = null;

    #[ORM\ManyToOne(targetEntity: Company::class, inversedBy: 'campaigns')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['Campaign:read', 'Campaign:read:admin', 'Campaign:write:admin'])]
    #[Assert\NotNull(message: 'Campaign must belong to a company')]
    private ?CompanyInterface $company = null;

    /**
     * @var Collection<int, ChannelInterface>
     */
    #[ORM\OneToMany(targetEntity: Channel::class, mappedBy: 'campaign', cascade: ['persist'], orphanRemoval: true)]
    #[Groups(['Campaign:read', 'Campaign:read:admin'])]
    private Collection $channels;

    public function __construct()
    {
        $this->channels = new ArrayCollection();
        $this->status = CampaignStatus::draft(); // Default status
        // TimestampableTrait handles createdAt and updatedAt automatically
    }

    /**
     * Factory method for creating a new campaign.
     *
     * New campaigns start in 'draft' state by default (Workflow Pattern).
     */
    public static function create(
        string $name,
        CompanyInterface $company,
        ?CampaignStatus $status = null,
        ?\DateTimeImmutable $startDate = null,
        ?\DateTimeImmutable $endDate = null,
        ?string $description = null
    ): self {
        $campaign = new self();
        $campaign->name = $name;
        $campaign->company = $company;
        if ($status !== null) {
            $campaign->status = $status;
        }
        // else: keep default CampaignStatus::draft() from constructor
        $campaign->startDate = $startDate;
        $campaign->endDate = $endDate;
        $campaign->description = $description;

        return $campaign;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getStatus(): CampaignStatus
    {
        return $this->status;
    }

    public function setStatus(CampaignStatus|string $status): void
    {
        $this->status = is_string($status) ? CampaignStatus::fromString($status) : $status;
    }

    public function activate(): void
    {
        if ($this->status->isActive()) {
            return;
        }

        $this->status = CampaignStatus::active();
    }

    public function pause(): void
    {
        if ($this->status->isPaused()) {
            return;
        }

        $this->status = CampaignStatus::paused();
    }

    public function complete(): void
    {
        if ($this->status->isCompleted()) {
            return;
        }

        $this->status = CampaignStatus::completed();
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function isPaused(): bool
    {
        return $this->status->isPaused();
    }

    public function isCompleted(): bool
    {
        return $this->status->isCompleted();
    }

    public function isDraft(): bool
    {
        return $this->status->isDraft();
    }

    public function isArchived(): bool
    {
        return $this->status->isArchived();
    }

    public function getStartDate(): ?\DateTimeImmutable
    {
        return $this->startDate;
    }

    public function setStartDate(?\DateTimeImmutable $startDate): void
    {
        $this->startDate = $startDate;
    }

    public function getEndDate(): ?\DateTimeImmutable
    {
        return $this->endDate;
    }

    public function setEndDate(?\DateTimeImmutable $endDate): void
    {
        $this->endDate = $endDate;
    }

    public function getCompany(): ?CompanyInterface
    {
        return $this->company;
    }

    public function setCompany(?CompanyInterface $company): void
    {
        $this->company = $company;
    }

    /**
     * @return Collection<int, ChannelInterface>
     */
    public function getChannels(): Collection
    {
        return $this->channels;
    }

    public function addChannel(ChannelInterface $channel): void
    {
        if (!$this->channels->contains($channel)) {
            $this->channels->add($channel);
            $channel->setCampaign($this);
        }
    }

    public function removeChannel(ChannelInterface $channel): void
    {
        if ($this->channels->removeElement($channel)) {
            if ($channel->getCampaign() === $this) {
                $channel->setCampaign(null);
            }
        }
    }

    #[Groups(['Campaign:read', 'Campaign:read:admin'])]
    public function getTotalChannels(): int
    {
        return $this->channels->count();
    }

    #[Groups(['Campaign:read', 'Campaign:read:admin'])]
    public function getTotalClicks(): int
    {
        $total = 0;
        foreach ($this->channels as $channel) {
            $total += $channel->getTotalClicks();
        }

        return $total;
    }

    // TimestampableTrait provides getCreatedAt(), setCreatedAt(), getUpdatedAt(), setUpdatedAt()
}
