<?php

declare(strict_types=1);

namespace App\CampaignManagement\Application\Command\ApplyCampaignTransition;

use App\CampaignManagement\Domain\Exception\WorkflowTransitionException;
use App\CampaignManagement\Domain\Model\CampaignInterface;
use App\CampaignManagement\Domain\Repository\CampaignRepositoryInterface;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Handler for applying workflow transitions to campaigns.
 */
final readonly class ApplyCampaignTransitionHandler
{
    public function __construct(
        private CampaignRepositoryInterface $campaignRepository,
        private WorkflowInterface $campaignStatusStateMachine,
    ) {
    }

    public function __invoke(ApplyCampaignTransitionCommand $command): CampaignInterface
    {
        // Find campaign
        $campaign = $this->campaignRepository->find($command->campaignId);
        if ($campaign === null) {
            throw new WorkflowTransitionException("Campaign with ID {$command->campaignId} not found");
        }

        // Check if transition can be applied
        if (!$this->campaignStatusStateMachine->can($campaign, $command->transition)) {
            $currentStatus = $campaign->getStatus();
            $availableTransitions = implode(', ', array_map(
                fn($t) => $t->getName(),
                $this->campaignStatusStateMachine->getEnabledTransitions($campaign)
            ));

            throw new WorkflowTransitionException(
                "Transition '{$command->transition}' cannot be applied to campaign in status '{$currentStatus}'. " .
                "Available transitions: {$availableTransitions}"
            );
        }

        // Apply transition
        $this->campaignStatusStateMachine->apply($campaign, $command->transition);

        // Persist changes (workflow events will be dispatched automatically)
        $this->campaignRepository->add($campaign);

        return $campaign;
    }
}
