<?php

declare(strict_types=1);

namespace App\CampaignManagement\Application\Command\DuplicateCampaign;

use App\CampaignManagement\Domain\Model\Campaign;
use App\CampaignManagement\Domain\Model\CampaignInterface;
use App\CampaignManagement\Domain\Repository\CampaignRepositoryInterface;
use App\CampaignManagement\Infrastructure\Sylius\Factory\CampaignFactory;
use App\CampaignManagement\Infrastructure\Sylius\Factory\ChannelFactory;

/**
 * Handler for duplicating campaigns.
 */
final readonly class DuplicateCampaignHandler
{
    public function __construct(
        private CampaignRepositoryInterface $campaignRepository,
        private CampaignFactory $campaignFactory,
        private ChannelFactory $channelFactory,
    ) {
    }

    public function __invoke(DuplicateCampaignCommand $command): CampaignInterface
    {
        // Find source campaign
        $sourceCampaign = $this->campaignRepository->find($command->sourceCampaignId);
        if ($sourceCampaign === null) {
            throw new \RuntimeException("Campaign with ID {$command->sourceCampaignId} not found");
        }

        // Create new campaign with same company
        $newCampaign = $this->campaignFactory->createNew();
        $newCampaign->setName($command->newCampaignName);
        $newCampaign->setCompany($sourceCampaign->getCompany());
        $newCampaign->setStatus('draft'); // Always start as draft
        $newCampaign->setDescription($sourceCampaign->getDescription());

        // Handle dates
        if ($command->keepDates) {
            $newCampaign->setStartDate($sourceCampaign->getStartDate());
            $newCampaign->setEndDate($sourceCampaign->getEndDate());
        } else {
            // Set new dates starting from today
            $newCampaign->setStartDate(new \DateTimeImmutable());
            if ($sourceCampaign->getEndDate() !== null && $sourceCampaign->getStartDate() !== null) {
                $duration = $sourceCampaign->getEndDate()->diff($sourceCampaign->getStartDate());
                $newCampaign->setEndDate((new \DateTimeImmutable())->add($duration));
            }
        }

        // Duplicate channels if requested
        if ($command->duplicateChannels) {
            foreach ($sourceCampaign->getChannels() as $sourceChannel) {
                $newChannel = $this->channelFactory->createNew();
                $newChannel->setName($sourceChannel->getName() . ' (copie)');
                $newChannel->setTargetUrl($sourceChannel->getTargetUrl());
                $newChannel->setType($sourceChannel->getType());
                $newChannel->setCampaign($newCampaign);
                // Note: Bitlink will need to be regenerated separately

                $newCampaign->addChannel($newChannel);
            }
        }

        // Persist new campaign
        $this->campaignRepository->add($newCampaign);

        return $newCampaign;
    }
}
