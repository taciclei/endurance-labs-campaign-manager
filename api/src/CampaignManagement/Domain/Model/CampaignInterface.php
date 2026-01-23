<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Model;

use App\CampaignManagement\Domain\Model\ValueObject\CampaignStatus;
use App\Tenant\Domain\Model\CompanyInterface;
use Doctrine\Common\Collections\Collection;
use Sylius\Component\Resource\Model\ResourceInterface;
use Sylius\Component\Resource\Model\TimestampableInterface;

/**
 * Campaign Domain Interface.
 *
 * Extends Sylius ResourceInterface for resource management capabilities.
 */
interface CampaignInterface extends ResourceInterface, TimestampableInterface
{
    public function getId(): ?int;

    public function getName(): string;

    public function setName(string $name): void;

    public function getDescription(): ?string;

    public function setDescription(?string $description): void;

    public function getStatus(): CampaignStatus;

    public function setStatus(CampaignStatus|string $status): void;

    public function activate(): void;

    public function pause(): void;

    public function complete(): void;

    public function isActive(): bool;

    public function isPaused(): bool;

    public function isCompleted(): bool;

    public function getStartDate(): ?\DateTimeImmutable;

    public function setStartDate(?\DateTimeImmutable $startDate): void;

    public function getEndDate(): ?\DateTimeImmutable;

    public function setEndDate(?\DateTimeImmutable $endDate): void;

    public function getCompany(): ?CompanyInterface;

    public function setCompany(?CompanyInterface $company): void;

    /**
     * @return Collection<int, ChannelInterface>
     */
    public function getChannels(): Collection;

    public function addChannel(ChannelInterface $channel): void;

    public function removeChannel(ChannelInterface $channel): void;

    public function getTotalChannels(): int;

    public function getTotalClicks(): int;

    public function getCreatedAt(): ?\DateTimeInterface;

    public function setCreatedAt(?\DateTimeInterface $createdAt): void;

    public function getUpdatedAt(): ?\DateTimeInterface;

    public function setUpdatedAt(?\DateTimeInterface $updatedAt): void;
}
