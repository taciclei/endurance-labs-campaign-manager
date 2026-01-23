<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\ApiPlatform\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\CampaignManagement\Application\Command\ApplyCampaignTransition\ApplyCampaignTransitionCommand;
use App\CampaignManagement\Application\Command\ApplyCampaignTransition\ApplyCampaignTransitionHandler;
use App\CampaignManagement\Domain\Exception\WorkflowTransitionException;
use App\CampaignManagement\Domain\Model\CampaignInterface;
use App\CampaignManagement\Domain\Repository\CampaignRepositoryInterface;
use App\CampaignManagement\Infrastructure\ApiPlatform\Dto\ApplyTransitionRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Processor for applying workflow transitions to campaigns.
 *
 * @implements ProcessorInterface<ApplyTransitionRequest, CampaignInterface>
 */
final readonly class ApplyCampaignTransitionProcessor implements ProcessorInterface
{
    public function __construct(
        private ApplyCampaignTransitionHandler $handler,
        private CampaignRepositoryInterface $campaignRepository,
    ) {
    }

    /**
     * @param ApplyTransitionRequest $data
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CampaignInterface
    {
        if (!$data instanceof ApplyTransitionRequest) {
            throw new \InvalidArgumentException('Expected ApplyTransitionRequest');
        }

        $campaignId = (int) $uriVariables['id'];

        $command = new ApplyCampaignTransitionCommand(
            campaignId: $campaignId,
            transition: $data->transition,
        );

        try {
            // Apply the transition (this persists the campaign)
            $this->handler->__invoke($command);
        } catch (WorkflowTransitionException $e) {
            // Check if it's a "not found" error
            if (str_contains($e->getMessage(), 'not found')) {
                throw new HttpException(404, $e->getMessage(), $e);
            }

            // Convert to HttpException with 422 status so the message is displayed
            // (500 errors have messages sanitized for security)
            throw new HttpException(422, $e->getMessage(), $e);
        }

        // Reload the campaign from database to ensure it's properly managed
        $campaign = $this->campaignRepository->find($campaignId);
        if ($campaign === null) {
            throw new \RuntimeException("Campaign with ID {$campaignId} not found after transition");
        }

        return $campaign;
    }
}
