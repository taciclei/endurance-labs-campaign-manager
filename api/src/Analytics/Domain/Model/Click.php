<?php

declare(strict_types=1);

namespace App\Analytics\Domain\Model;

use App\CampaignManagement\Domain\Model\ChannelInterface;
use App\Shared\Domain\Model\TimestampableTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Click Domain Model.
 *
 * Represents a click event on a Channel (Bitlink), synchronized from Bitly API.
 * Provides historical click data beyond Bitly's 120-day retention limit.
 *
 * @see https://schema.org/InteractionCounter
 */
#[ORM\Entity]
#[ORM\Table(name: 'clicks')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['clicked_at'], name: 'idx_clicked_at')]
#[ORM\Index(columns: ['country'], name: 'idx_country')]
class Click implements ClickInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\Column(type: Types::INTEGER)]
    #[Groups(['Click:read', 'Click:read:admin', 'ChannelStats:read', 'CampaignStats:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: 'App\CampaignManagement\Domain\Model\Channel', inversedBy: 'clicks')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    #[Groups(['Click:read', 'Click:read:admin'])]
    private ?ChannelInterface $channel = null;

    /**
     * Date and time when the click occurred.
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Assert\NotNull]
    #[Groups(['Click:read', 'Click:read:admin', 'ChannelStats:read', 'CampaignStats:read'])]
    private ?\DateTimeImmutable $clickedAt = null;

    /**
     * ISO 3166-1 alpha-2 country code (e.g., "FR", "US").
     */
    #[ORM\Column(type: Types::STRING, length: 10, nullable: true)]
    #[Assert\Length(max: 10)]
    #[Groups(['Click:read', 'Click:read:admin', 'ChannelStats:read', 'CampaignStats:read'])]
    private ?string $country = null;

    /**
     * Number of clicks for this entry (aggregated by Bitly).
     */
    #[ORM\Column(type: Types::INTEGER)]
    #[Assert\PositiveOrZero]
    #[Groups(['Click:read', 'Click:read:admin', 'ChannelStats:read', 'CampaignStats:read'])]
    private int $count = 0;

    public function __construct()
    {
        // TimestampableTrait handles createdAt and updatedAt automatically
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getChannel(): ?ChannelInterface
    {
        return $this->channel;
    }

    public function setChannel(?ChannelInterface $channel): void
    {
        $this->channel = $channel;
    }

    public function getClickedAt(): ?\DateTimeImmutable
    {
        return $this->clickedAt;
    }

    public function setClickedAt(?\DateTimeImmutable $clickedAt): void
    {
        $this->clickedAt = $clickedAt;
    }

    public function getCountry(): ?string
    {
        return $this->country;
    }

    public function setCountry(?string $country): void
    {
        $this->country = $country;
    }

    public function getCount(): int
    {
        return $this->count;
    }

    public function setCount(int $count): void
    {
        $this->count = $count;
    }

    public function incrementCount(int $amount = 1): void
    {
        $this->count += $amount;
    }
}
