<?php

declare(strict_types=1);

namespace App\CampaignManagement\Application\Command\ApplyCampaignTransition;

/**
 * Command to apply a workflow transition to a campaign.
 */
final readonly class ApplyCampaignTransitionCommand
{
    public function __construct(
        public int $campaignId,
        public string $transition,
    ) {
    }
}
