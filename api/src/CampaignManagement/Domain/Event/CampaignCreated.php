<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Event;

use Symfony\Contracts\EventDispatcher\Event;

/**
 * Domain Event: Campaign was created.
 *
 * Dispatched when a new campaign is created in the system.
 * Other contexts can listen to this event to perform actions like:
 * - Sending notifications
 * - Creating audit logs
 * - Initializing analytics tracking
 */
final class CampaignCreated extends Event
{
    public const NAME = 'campaign_management.campaign.created';

    public function __construct(
        public readonly int $campaignId,
        public readonly string $campaignName,
        public readonly int $companyId,
        public readonly string $companyName,
        public readonly string $status,
        public readonly \DateTimeImmutable $createdAt,
        public readonly ?int $createdBy = null,
    ) {}

    public function toArray(): array
    {
        return [
            'campaignId' => $this->campaignId,
            'campaignName' => $this->campaignName,
            'companyId' => $this->companyId,
            'companyName' => $this->companyName,
            'status' => $this->status,
            'createdAt' => $this->createdAt->format(\DateTimeInterface::ATOM),
            'createdBy' => $this->createdBy,
        ];
    }
}
