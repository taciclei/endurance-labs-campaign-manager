<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Model;

use Doctrine\Common\Collections\Collection;
use Sylius\Component\Resource\Model\ResourceInterface;
use Sylius\Component\Resource\Model\TimestampableInterface;

/**
 * Channel Domain Interface.
 *
 * Extends Sylius ResourceInterface for resource management capabilities.
 */
interface ChannelInterface extends ResourceInterface, TimestampableInterface
{
    public function getId(): ?int;

    public function getName(): string;

    public function setName(string $name): void;

    public function getTargetUrl(): string;

    public function setTargetUrl(string $targetUrl): void;

    public function getBitlink(): ?string;

    public function setBitlink(?string $bitlink): void;

    public function hasBitlink(): bool;

    public function getDescription(): ?string;

    public function setDescription(?string $description): void;

    public function getCampaign(): ?CampaignInterface;

    public function setCampaign(?CampaignInterface $campaign): void;

    /**
     * @return Collection<int, mixed>
     */
    public function getClicks(): Collection;

    public function getTotalClicks(): int;

    public function getCreatedAt(): ?\DateTimeInterface;

    public function setCreatedAt(?\DateTimeInterface $createdAt): void;

    public function getUpdatedAt(): ?\DateTimeInterface;

    public function setUpdatedAt(?\DateTimeInterface $updatedAt): void;
}
