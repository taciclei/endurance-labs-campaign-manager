<?php

declare(strict_types=1);

namespace App\Analytics\Domain\Event;

use App\Analytics\Domain\Model\ClickInterface;

/**
 * Domain Event emitted when a Click is recorded in the system.
 *
 * This event can be used to trigger side effects such as:
 * - Updating campaign statistics cache
 * - Sending notifications when thresholds are reached
 * - Analytics tracking
 * - Audit logging
 */
final readonly class ClickRecorded
{
    public function __construct(
        private ClickInterface $click,
        private \DateTimeImmutable $occurredAt = new \DateTimeImmutable(),
    ) {
    }

    public function getClick(): ClickInterface
    {
        return $this->click;
    }

    public function getOccurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function getClickCount(): int
    {
        return $this->click->getCount();
    }

    public function getCountry(): ?string
    {
        return $this->click->getCountry();
    }

    public function getChannelId(): ?int
    {
        return $this->click->getChannel()?->getId();
    }

    public function toArray(): array
    {
        return [
            'click_id' => $this->click->getId(),
            'channel_id' => $this->getChannelId(),
            'count' => $this->getClickCount(),
            'country' => $this->getCountry(),
            'clicked_at' => $this->click->getClickedAt()->format('Y-m-d H:i:s'),
            'occurred_at' => $this->occurredAt->format('Y-m-d H:i:s'),
        ];
    }
}
