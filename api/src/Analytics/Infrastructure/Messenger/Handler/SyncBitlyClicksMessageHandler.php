<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\Messenger\Handler;

use App\Analytics\Application\Command\SyncClicksFromBitly\SyncClicksFromBitlyCommand;
use App\Analytics\Application\Command\SyncClicksFromBitly\SyncClicksFromBitlyHandler;
use App\Analytics\Infrastructure\Messenger\Message\SyncBitlyClicksMessage;
use App\CampaignManagement\Domain\Repository\CampaignRepositoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Asynchronous handler for Bitly click synchronization messages.
 *
 * Processes SyncBitlyClicksMessage in the background, delegating to
 * the SyncClicksFromBitlyHandler for the actual synchronization logic.
 */
#[AsMessageHandler]
final readonly class SyncBitlyClicksMessageHandler
{
    public function __construct(
        private SyncClicksFromBitlyHandler $syncHandler,
        private CampaignRepositoryInterface $campaignRepository,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(SyncBitlyClicksMessage $message): void
    {
        $this->logger->info('Starting async Bitly synchronization', [
            'campaign_id' => $message->campaignId,
            'start_date' => $message->startDate->format('Y-m-d'),
            'end_date' => $message->endDate->format('Y-m-d'),
            'days' => $message->days,
        ]);

        try {
            if ($message->campaignId !== null) {
                // Sync specific campaign's channels
                $campaign = $this->campaignRepository->find($message->campaignId);
                if ($campaign === null) {
                    throw new \RuntimeException("Campaign with ID {$message->campaignId} not found");
                }

                $totalSynced = 0;
                $totalErrors = 0;

                foreach ($campaign->getChannels() as $channel) {
                    $command = SyncClicksFromBitlyCommand::forChannel(
                        $channel,
                        $message->startDate,
                        $message->endDate
                    );

                    $result = $this->syncHandler->__invoke($command);
                    $totalSynced += $result['synced'];
                    $totalErrors += $result['errors'];
                }

                $this->logger->info('Async Bitly synchronization completed for campaign', [
                    'campaign_id' => $message->campaignId,
                    'channels_processed' => $campaign->getChannels()->count(),
                    'synced' => $totalSynced,
                    'errors' => $totalErrors,
                ]);
            } else {
                // Sync all channels
                $command = SyncClicksFromBitlyCommand::forAllChannels(
                    $message->startDate,
                    $message->endDate
                );

                $result = $this->syncHandler->__invoke($command);

                $this->logger->info('Async Bitly synchronization completed for all channels', [
                    'synced' => $result['synced'],
                    'errors' => $result['errors'],
                ]);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Async Bitly synchronization failed', [
                'campaign_id' => $message->campaignId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Re-throw to mark message as failed and route to failure_transport
            throw $e;
        }
    }
}
