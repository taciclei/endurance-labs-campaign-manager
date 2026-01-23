<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\Messenger\Message;

/**
 * Asynchronous message for Bitly click synchronization.
 *
 * This message is dispatched to the async transport for background processing
 * of Bitly click data synchronization.
 */
final readonly class SyncBitlyClicksMessage
{
    public function __construct(
        public ?int $campaignId,
        public \DateTimeImmutable $startDate,
        public \DateTimeImmutable $endDate,
        public int $days,
    ) {
    }

    public static function forAllChannels(int $days): self
    {
        $endDate = new \DateTimeImmutable();
        $startDate = $endDate->modify("-{$days} days");

        return new self(
            campaignId: null,
            startDate: $startDate,
            endDate: $endDate,
            days: $days,
        );
    }

    public static function forCampaign(int $campaignId, int $days): self
    {
        $endDate = new \DateTimeImmutable();
        $startDate = $endDate->modify("-{$days} days");

        return new self(
            campaignId: $campaignId,
            startDate: $startDate,
            endDate: $endDate,
            days: $days,
        );
    }
}
