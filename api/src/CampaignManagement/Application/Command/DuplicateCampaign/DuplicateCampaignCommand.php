<?php

declare(strict_types=1);

namespace App\CampaignManagement\Application\Command\DuplicateCampaign;

/**
 * Command to duplicate an existing campaign with its channels.
 */
final readonly class DuplicateCampaignCommand
{
    public function __construct(
        public int $sourceCampaignId,
        public string $newCampaignName,
        public bool $duplicateChannels = true,
        public bool $keepDates = false,
    ) {
    }
}
