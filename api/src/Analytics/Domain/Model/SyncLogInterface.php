<?php

declare(strict_types=1);

namespace App\Analytics\Domain\Model;

use App\CampaignManagement\Domain\Model\CampaignInterface;
use Sylius\Component\Resource\Model\ResourceInterface;
use Sylius\Component\Resource\Model\TimestampableInterface;

interface SyncLogInterface extends ResourceInterface, TimestampableInterface
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_RUNNING = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    public const TYPE_SCHEDULED = 'scheduled';
    public const TYPE_MANUAL = 'manual';

    public function getId(): ?int;

    public function getType(): string;

    public function setType(string $type): self;

    public function getStatus(): string;

    public function setStatus(string $status): self;

    public function getCampaign(): ?CampaignInterface;

    public function setCampaign(?CampaignInterface $campaign): self;

    public function getDays(): int;

    public function setDays(int $days): self;

    public function getChannelsSynced(): int;

    public function setChannelsSynced(int $channelsSynced): self;

    public function incrementChannelsSynced(): self;

    public function getChannelsErrors(): int;

    public function setChannelsErrors(int $channelsErrors): self;

    public function incrementChannelsErrors(): self;

    public function getClicksInserted(): int;

    public function setClicksInserted(int $clicksInserted): self;

    public function addClicksInserted(int $count): self;

    public function getClicksUpdated(): int;

    public function setClicksUpdated(int $clicksUpdated): self;

    public function addClicksUpdated(int $count): self;

    public function getDetails(): ?array;

    public function setDetails(?array $details): self;

    public function addDetail(string $key, mixed $value): self;

    public function getErrorMessage(): ?string;

    public function setErrorMessage(?string $errorMessage): self;

    public function getStartedAt(): \DateTimeImmutable;

    public function getCompletedAt(): ?\DateTimeImmutable;

    public function setCompletedAt(?\DateTimeImmutable $completedAt): self;

    public function markAsCompleted(): self;

    public function markAsFailed(string $errorMessage): self;

    public function getDurationSeconds(): ?int;
}
