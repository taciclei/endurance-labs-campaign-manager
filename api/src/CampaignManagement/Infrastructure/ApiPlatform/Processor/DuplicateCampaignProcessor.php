<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\ApiPlatform\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\CampaignManagement\Application\Command\DuplicateCampaign\DuplicateCampaignCommand;
use App\CampaignManagement\Application\Command\DuplicateCampaign\DuplicateCampaignHandler;
use App\CampaignManagement\Domain\Model\CampaignInterface;
use App\CampaignManagement\Domain\Repository\CampaignRepositoryInterface;
use App\CampaignManagement\Infrastructure\ApiPlatform\Dto\DuplicateCampaignRequest;

/**
 * Processor for duplicating campaigns.
 *
 * @implements ProcessorInterface<DuplicateCampaignRequest, CampaignInterface>
 */
final readonly class DuplicateCampaignProcessor implements ProcessorInterface
{
    public function __construct(
        private DuplicateCampaignHandler $handler,
        private CampaignRepositoryInterface $campaignRepository,
    ) {
    }

    /**
     * @param DuplicateCampaignRequest $data
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CampaignInterface
    {
        if (!$data instanceof DuplicateCampaignRequest) {
            throw new \InvalidArgumentException('Expected DuplicateCampaignRequest');
        }

        $sourceCampaignId = (int) $uriVariables['id'];

        $command = new DuplicateCampaignCommand(
            sourceCampaignId: $sourceCampaignId,
            newCampaignName: $data->newName,
            duplicateChannels: $data->duplicateChannels,
            keepDates: $data->keepDates,
        );

        // Duplicate the campaign (this persists the new campaign)
        $newCampaign = $this->handler->__invoke($command);

        // Reload the campaign from database to ensure it's properly managed
        $campaign = $this->campaignRepository->find($newCampaign->getId());
        if ($campaign === null) {
            throw new \RuntimeException("Campaign with ID {$newCampaign->getId()} not found after duplication");
        }

        return $campaign;
    }
}
