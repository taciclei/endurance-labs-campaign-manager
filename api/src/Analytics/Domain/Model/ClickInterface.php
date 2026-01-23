<?php

declare(strict_types=1);

namespace App\Analytics\Domain\Model;

use App\CampaignManagement\Domain\Model\ChannelInterface;
use Sylius\Component\Resource\Model\ResourceInterface;
use Sylius\Component\Resource\Model\TimestampableInterface;

/**
 * Click Domain Interface.
 *
 * Extends Sylius ResourceInterface for resource management capabilities.
 */
interface ClickInterface extends ResourceInterface, TimestampableInterface
{
    public function getId(): ?int;

    public function getChannel(): ?ChannelInterface;

    public function setChannel(?ChannelInterface $channel): void;

    public function getClickedAt(): ?\DateTimeImmutable;

    public function setClickedAt(?\DateTimeImmutable $clickedAt): void;

    public function getCountry(): ?string;

    public function setCountry(?string $country): void;

    public function getCount(): int;

    public function setCount(int $count): void;

    public function incrementCount(int $amount = 1): void;
}
