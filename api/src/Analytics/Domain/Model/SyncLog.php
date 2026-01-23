<?php

declare(strict_types=1);

namespace App\Analytics\Domain\Model;

use App\CampaignManagement\Domain\Model\Campaign;
use App\CampaignManagement\Domain\Model\CampaignInterface;
use App\Shared\Domain\Model\TimestampableTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * Journal des synchronisations Bitly.
 */
#[ORM\Entity]
#[ORM\Table(name: 'sync_logs')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['started_at'])]
#[ORM\Index(columns: ['status'])]
class SyncLog implements SyncLogInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\Column(type: Types::INTEGER)]
    #[Groups(['SyncLog:read'])]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 20)]
    #[Groups(['SyncLog:read'])]
    private string $type = self::TYPE_MANUAL;

    #[ORM\Column(type: Types::STRING, length: 20)]
    #[Groups(['SyncLog:read'])]
    private string $status = self::STATUS_PENDING;

    #[ORM\ManyToOne(targetEntity: Campaign::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    #[Groups(['SyncLog:read'])]
    private ?CampaignInterface $campaign = null;

    #[ORM\Column(type: Types::INTEGER)]
    #[Groups(['SyncLog:read'])]
    private int $days = 30;

    #[ORM\Column(type: Types::INTEGER)]
    #[Groups(['SyncLog:read'])]
    private int $channelsSynced = 0;

    #[ORM\Column(type: Types::INTEGER)]
    #[Groups(['SyncLog:read'])]
    private int $channelsErrors = 0;

    #[ORM\Column(type: Types::INTEGER)]
    #[Groups(['SyncLog:read'])]
    private int $clicksInserted = 0;

    #[ORM\Column(type: Types::INTEGER)]
    #[Groups(['SyncLog:read'])]
    private int $clicksUpdated = 0;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups(['SyncLog:read:detail'])]
    private ?array $details = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['SyncLog:read'])]
    private ?string $errorMessage = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Groups(['SyncLog:read'])]
    private \DateTimeImmutable $startedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    #[Groups(['SyncLog:read'])]
    private ?\DateTimeImmutable $completedAt = null;

    public function __construct()
    {
        $this->startedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getCampaign(): ?CampaignInterface
    {
        return $this->campaign;
    }

    public function setCampaign(?CampaignInterface $campaign): self
    {
        $this->campaign = $campaign;

        return $this;
    }

    public function getDays(): int
    {
        return $this->days;
    }

    public function setDays(int $days): self
    {
        $this->days = $days;

        return $this;
    }

    public function getChannelsSynced(): int
    {
        return $this->channelsSynced;
    }

    public function setChannelsSynced(int $channelsSynced): self
    {
        $this->channelsSynced = $channelsSynced;

        return $this;
    }

    public function incrementChannelsSynced(): self
    {
        ++$this->channelsSynced;

        return $this;
    }

    public function getChannelsErrors(): int
    {
        return $this->channelsErrors;
    }

    public function setChannelsErrors(int $channelsErrors): self
    {
        $this->channelsErrors = $channelsErrors;

        return $this;
    }

    public function incrementChannelsErrors(): self
    {
        ++$this->channelsErrors;

        return $this;
    }

    public function getClicksInserted(): int
    {
        return $this->clicksInserted;
    }

    public function setClicksInserted(int $clicksInserted): self
    {
        $this->clicksInserted = $clicksInserted;

        return $this;
    }

    public function addClicksInserted(int $count): self
    {
        $this->clicksInserted += $count;

        return $this;
    }

    public function getClicksUpdated(): int
    {
        return $this->clicksUpdated;
    }

    public function setClicksUpdated(int $clicksUpdated): self
    {
        $this->clicksUpdated = $clicksUpdated;

        return $this;
    }

    public function addClicksUpdated(int $count): self
    {
        $this->clicksUpdated += $count;

        return $this;
    }

    public function getDetails(): ?array
    {
        return $this->details;
    }

    public function setDetails(?array $details): self
    {
        $this->details = $details;

        return $this;
    }

    public function addDetail(string $key, mixed $value): self
    {
        if ($this->details === null) {
            $this->details = [];
        }
        $this->details[$key] = $value;

        return $this;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function setErrorMessage(?string $errorMessage): self
    {
        $this->errorMessage = $errorMessage;

        return $this;
    }

    public function getStartedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getCompletedAt(): ?\DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function setCompletedAt(?\DateTimeImmutable $completedAt): self
    {
        $this->completedAt = $completedAt;

        return $this;
    }

    public function markAsCompleted(): self
    {
        $this->status = self::STATUS_COMPLETED;
        $this->completedAt = new \DateTimeImmutable();

        return $this;
    }

    public function markAsFailed(string $errorMessage): self
    {
        $this->status = self::STATUS_FAILED;
        $this->errorMessage = $errorMessage;
        $this->completedAt = new \DateTimeImmutable();

        return $this;
    }

    #[Groups(['SyncLog:read'])]
    public function getDurationSeconds(): ?int
    {
        if ($this->completedAt === null) {
            return null;
        }

        return $this->completedAt->getTimestamp() - $this->startedAt->getTimestamp();
    }
}
