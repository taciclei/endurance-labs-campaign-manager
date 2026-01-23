<?php

declare(strict_types=1);

namespace App\Message;

/**
 * Message pour déclencher la synchronisation périodique Bitly.
 */
final readonly class BitlySyncMessage
{
    public function __construct(
        public ?int $campaignId = null,
        public int $days = 120,
        public bool $isScheduled = false,
    ) {
    }
}
