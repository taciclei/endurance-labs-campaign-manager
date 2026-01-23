<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Model;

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
use Doctrine\Common\Collections\ArrayCollection;
use App\Shared\Domain\Model\TimestampableTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use App\CampaignManagement\Domain\Model\ValueObject\ChannelType;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Serializer\Annotation\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Channel Domain Model.
 *
 * Represents a distribution channel for a campaign (with Bitlink).
 *
 * **Pragmatic DDD Compromise**: #[ApiResource] on entity (not separate Resource class).
 * API Platform's IRI generation is incompatible with empty Resource configuration classes
 * when using custom processors. Domain logic remains pure; only API metadata annotations here.
 */
#[ApiResource(
    shortName: 'Channel',
    operations: [
        new GetCollection(
            uriTemplate: '/admin/channels{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            paginationClientItemsPerPage: true,
        ),
        new Get(
            uriTemplate: '/admin/channels/{id}{._format}',
            provider: \App\CampaignManagement\Infrastructure\ApiPlatform\Provider\ChannelItemProvider::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
        new Post(
            uriTemplate: '/admin/channels{._format}',
            processor: \App\CampaignManagement\Infrastructure\ApiPlatform\Processor\CreateChannelProcessor::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            validate: false, // Validation handled in processor
        ),
        new Put(
            uriTemplate: '/admin/channels/{id}{._format}',
            provider: \App\CampaignManagement\Infrastructure\ApiPlatform\Provider\ChannelItemProvider::class,
            processor: \App\CampaignManagement\Infrastructure\ApiPlatform\Processor\UpdateChannelProcessor::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            validate: false, // Validation handled in processor
        ),
        new Patch(
            uriTemplate: '/admin/channels/{id}{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
        new Delete(
            uriTemplate: '/admin/channels/{id}{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
    ],
    normalizationContext: [
        'groups' => ['Channel:read:admin'],
        'skip_null_values' => true,
    ],
    denormalizationContext: [
        'groups' => ['Channel:write:admin'],
    ],
    mercure: true,
)]
#[ApiResource(
    shortName: 'Channel',
    operations: [
        new GetCollection(
            uriTemplate: '/channels{._format}',
            security: 'is_granted("OIDC_USER")',
            paginationClientItemsPerPage: true,
        ),
        new Get(
            uriTemplate: '/channels/{id}{._format}',
            security: 'is_granted("OIDC_USER")',
        ),
    ],
    normalizationContext: [
        'groups' => ['Channel:read'],
        'skip_null_values' => true,
    ],
)]
#[ApiFilter(SearchFilter::class, properties: [
    'name' => 'partial',
    'campaign' => 'exact',
])]
#[ApiFilter(OrderFilter::class, properties: ['name', 'createdAt'])]
#[ORM\Entity]
#[ORM\Table(name: 'channels')]
#[ORM\HasLifecycleCallbacks]
class Channel implements ChannelInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\Column(type: Types::INTEGER)]
    #[Groups(['Channel:read', 'Channel:read:admin', 'Campaign:read', 'Campaign:read:admin'])]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 255)]
    #[Groups(['Channel:read', 'Channel:read:admin', 'Channel:write:admin', 'Campaign:read', 'Campaign:read:admin'])]
    #[Assert\NotBlank(message: 'Channel name cannot be blank')]
    #[Assert\Length(min: 1, max: 255, minMessage: 'Channel name must be at least {{ limit }} characters', maxMessage: 'Channel name cannot exceed {{ limit }} characters')]
    private string $name;

    /**
     * Internal storage as string to avoid Doctrine/API Platform reflection issues.
     * Use getType()/setType() for type-safe access.
     */
    #[ORM\Column(type: 'string', length: 50)]
    #[SerializedName('type')] // Map JSON key "type" to property "typeValue"
    #[Groups(['Channel:write:admin'])] // Allow API Platform to deserialize as string
    #[Assert\NotNull(message: 'Channel type cannot be null')]
    private string $typeValue;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(['Channel:read', 'Channel:read:admin', 'Channel:write:admin'])]
    #[Assert\NotBlank(message: 'Target URL cannot be blank')]
    #[Assert\Url(message: 'Target URL must be a valid URL')]
    private string $targetUrl;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    #[Groups(['Channel:read', 'Channel:read:admin', 'Channel:write:admin', 'Campaign:read', 'Campaign:read:admin'])]
    private ?string $bitlink = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['Channel:read', 'Channel:read:admin', 'Channel:write:admin'])]
    private ?string $description = null;

    #[ORM\ManyToOne(targetEntity: Campaign::class, inversedBy: 'channels')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['Channel:read', 'Channel:read:admin', 'Channel:write:admin'])]
    #[Assert\NotNull(message: 'Channel must belong to a campaign')]
    private ?CampaignInterface $campaign = null;

    /**
     * @var Collection<int, mixed>
     * Note: Click entities will be from Analytics context
     */
    #[ORM\OneToMany(targetEntity: 'App\Analytics\Domain\Model\Click', mappedBy: 'channel', cascade: ['persist'], orphanRemoval: true)]
    #[Groups(['Channel:read:admin'])]
    private Collection $clicks;

    public function __construct()
    {
        $this->clicks = new ArrayCollection();
        // TimestampableTrait handles createdAt and updatedAt automatically
    }

    /**
     * Factory method for creating a new channel.
     */
    public static function create(
        string $name,
        ChannelType $type,
        string $targetUrl,
        CampaignInterface $campaign,
        ?string $bitlink = null,
        ?string $description = null
    ): self {
        $channel = new self();
        $channel->name = $name;
        $channel->setType($type); // Use setter to sync both type and typeValue
        $channel->targetUrl = $targetUrl;
        $channel->campaign = $campaign;
        $channel->bitlink = $bitlink;
        $channel->description = $description;

        return $channel;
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

    public function getType(): ChannelType
    {
        if (!isset($this->typeValue) || $this->typeValue === '') {
            return ChannelType::web(); // Default fallback
        }

        return ChannelType::fromString($this->typeValue);
    }

    /**
     * Serialization getter for API Platform.
     * Returns string value directly (no ChannelTypeNormalizer needed).
     */
    #[Groups(['Channel:read', 'Channel:read:admin', 'Campaign:read', 'Campaign:read:admin'])]
    #[SerializedName('type')] // Serialize as "type" in JSON output
    public function getTypeForSerialization(): string
    {
        return $this->getType()->getValue();
    }

    public function setType(ChannelType|string $type): void
    {
        if (is_string($type)) {
            $this->typeValue = $type;
        } else {
            $this->typeValue = $type->getValue();
        }
    }

    /**
     * Setter for typeValue (used by API Platform deserialization).
     * Accepts string directly.
     */
    public function setTypeValue(string $typeValue): void
    {
        $this->typeValue = $typeValue;
    }

    public function getTargetUrl(): string
    {
        return $this->targetUrl;
    }

    public function setTargetUrl(string $targetUrl): void
    {
        $this->targetUrl = $targetUrl;
    }

    public function getBitlink(): ?string
    {
        return $this->bitlink;
    }

    public function setBitlink(?string $bitlink): void
    {
        $this->bitlink = $bitlink;
    }

    public function hasBitlink(): bool
    {
        return $this->bitlink !== null && $this->bitlink !== '';
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getCampaign(): ?CampaignInterface
    {
        return $this->campaign;
    }

    public function setCampaign(?CampaignInterface $campaign): void
    {
        $this->campaign = $campaign;
    }

    /**
     * @return Collection<int, mixed>
     */
    public function getClicks(): Collection
    {
        return $this->clicks;
    }

    #[Groups(['Channel:read', 'Channel:read:admin', 'Campaign:read', 'Campaign:read:admin'])]
    public function getTotalClicks(): int
    {
        $total = 0;
        foreach ($this->clicks as $click) {
            // Assuming Click has a getCount() method
            if (method_exists($click, 'getCount')) {
                $total += $click->getCount();
            }
        }

        return $total;
    }

    // TimestampableTrait provides getCreatedAt(), setCreatedAt(), getUpdatedAt(), setUpdatedAt()
}
