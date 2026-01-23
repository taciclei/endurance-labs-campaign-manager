<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\ApiPlatform\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Analytics\Application\Command\SyncClicksFromBitly\SyncClicksFromBitlyCommand;
use App\Analytics\Application\Command\SyncClicksFromBitly\SyncClicksFromBitlyHandler;
use App\Analytics\Infrastructure\ApiPlatform\Dto\BitlySyncRequest;
use App\Analytics\Infrastructure\ApiPlatform\Dto\BitlySyncResponse;
use App\Analytics\Infrastructure\Messenger\Message\SyncBitlyClicksMessage;
use App\CampaignManagement\Domain\Repository\CampaignRepositoryInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * API Platform Processor for Bitly synchronization.
 *
 * Bridges API Platform to CQRS Command/Handler pattern.
 * Supports both synchronous and asynchronous execution:
 * - Synchronous: Executes immediately via SyncClicksFromBitlyHandler
 * - Asynchronous: Dispatches SyncBitlyClicksMessage to Symfony Messenger
 *
 * When async=true, the synchronization is queued for background processing
 * via the 'async' transport (Doctrine-based queue).
 */
final readonly class SyncClicksFromBitlyProcessor implements ProcessorInterface
{
    public function __construct(
        private SyncClicksFromBitlyHandler $handler,
        private CampaignRepositoryInterface $campaignRepository,
        private MessageBusInterface $messageBus,
    ) {
    }

    /**
     * @param BitlySyncRequest $data
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): BitlySyncResponse
    {
        if (!$data instanceof BitlySyncRequest) {
            throw new \InvalidArgumentException('Expected BitlySyncRequest');
        }

        $response = new BitlySyncResponse();
        $response->days = $data->days;
        $response->async = $data->async;
        $response->campaignId = $data->campaignId;
        $response->dispatchedAt = new \DateTimeImmutable();

        // Calculate date range based on days parameter
        $endDate = new \DateTimeImmutable();
        $startDate = $endDate->modify("-{$data->days} days");

        // If async mode requested, queue the synchronization via Symfony Messenger
        if ($data->async) {
            // Dispatch async message to the message bus
            if ($data->campaignId !== null) {
                $message = SyncBitlyClicksMessage::forCampaign($data->campaignId, $data->days);
            } else {
                $message = SyncBitlyClicksMessage::forAllChannels($data->days);
            }

            $this->messageBus->dispatch($message);

            $response->status = 'queued';
            $response->message = sprintf(
                'Synchronization has been queued for background processing (%d days%s).',
                $data->days,
                $data->campaignId !== null ? ", campaign ID {$data->campaignId}" : ', all campaigns'
            );
            $response->results = null;

            return $response;
        }

        // Synchronous mode: execute immediately
        try {
            // Create command based on campaign filter
            if ($data->campaignId !== null) {
                // Sync specific campaign's channels
                $campaign = $this->campaignRepository->find($data->campaignId);
                if ($campaign === null) {
                    throw new \RuntimeException("Campaign with ID {$data->campaignId} not found");
                }

                // Sync all channels of this campaign
                $results = [
                    'synced' => 0,
                    'errors' => 0,
                ];

                foreach ($campaign->getChannels() as $channel) {
                    $command = SyncClicksFromBitlyCommand::forChannel(
                        $channel,
                        $startDate,
                        $endDate
                    );

                    $channelResult = $this->handler->__invoke($command);
                    $results['synced'] += $channelResult['synced'];
                    $results['errors'] += $channelResult['errors'];
                }
            } else {
                // Sync all channels
                $command = SyncClicksFromBitlyCommand::forAllChannels(
                    $startDate,
                    $endDate
                );

                $results = $this->handler->__invoke($command);
            }

            $response->status = 'completed';
            $response->message = sprintf(
                'Synchronization completed. %d clicks synced, %d errors.',
                $results['synced'],
                $results['errors']
            );
            $response->results = $results;
        } catch (\Throwable $e) {
            $response->status = 'failed';
            $response->message = 'Synchronization failed: ' . $e->getMessage();
            $response->results = [
                'synced' => 0,
                'errors' => 1,
                'error_message' => $e->getMessage(),
            ];
        }

        return $response;
    }
}
