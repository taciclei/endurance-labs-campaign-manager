<?php

declare(strict_types=1);

namespace App\Analytics\Application\Command\SyncClicksFromBitly;

use App\Analytics\Domain\Event\ClickRecorded;
use App\Analytics\Domain\Event\ClickThresholdReached;
use App\Analytics\Domain\Repository\ClickRepositoryInterface;
use App\Analytics\Infrastructure\Sylius\Factory\ClickFactory;
use App\Bitly\Domain\Exception\BitlyApiException;
use App\Bitly\Domain\Model\ValueObject\BitlyLink;
use App\Bitly\Domain\Port\BitlyGatewayInterface;
use App\CampaignManagement\Domain\Repository\ChannelRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * Handler for SyncClicksFromBitlyCommand.
 *
 * Orchestrates the synchronization of click data from Bitly API to local database.
 * Uses BitlyGatewayInterface (Anticorruption Layer) to isolate external API dependency.
 */
final readonly class SyncClicksFromBitlyHandler
{
    public function __construct(
        private BitlyGatewayInterface $bitlyGateway,
        private ChannelRepositoryInterface $channelRepository,
        private ClickRepositoryInterface $clickRepository,
        private ClickFactory $clickFactory,
        private EntityManagerInterface $entityManager,
        private EventDispatcherInterface $eventDispatcher,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return array{synced: int, errors: int}
     */
    public function __invoke(SyncClicksFromBitlyCommand $command): array
    {
        $synced = 0;
        $errors = 0;

        // Determine channels to sync
        $channels = $command->channel !== null
            ? [$command->channel]
            : $this->channelRepository->findAllWithBitlinks();

        // Date range for synchronization
        $startDate = $command->startDate ?? new \DateTimeImmutable('-30 days');
        $endDate = $command->endDate ?? new \DateTimeImmutable();

        $this->logger->info('Starting Bitly clicks synchronization', [
            'channels_count' => count($channels),
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
        ]);

        foreach ($channels as $channel) {
            try {
                $bitlink = $channel->getBitlink();

                if ($bitlink === null || $bitlink === '') {
                    $this->logger->warning('Channel has no bitlink, skipping', [
                        'channel_id' => $channel->getId(),
                        'channel_name' => $channel->getName(),
                    ]);
                    continue;
                }

                // Convert string bitlink to Value Object
                $bitlinkVO = BitlyLink::fromString($bitlink);

                // Fetch clicks from Bitly API via Gateway (Anticorruption Layer)
                $clickStats = $this->bitlyGateway->getClickStats(
                    $bitlinkVO,
                    $startDate,
                    $endDate,
                    'day'
                );

                // Extract clicks array from ClickStats Value Object
                $clicksData = $clickStats->getClicks();

                // Create or update Click entities
                foreach ($clicksData as $clickData) {
                    try {
                        $click = $this->clickFactory->createFromBitlyData($channel, $clickData);

                        // Check if click already exists (by channel + date + country)
                        $existingClick = $this->clickRepository->findOneBy([
                            'channel' => $channel,
                            'clickedAt' => $click->getClickedAt(),
                            'country' => $click->getCountry(),
                        ]);

                        if ($existingClick !== null) {
                            // Update existing click count
                            $existingClick->setCount($click->getCount());
                            $this->eventDispatcher->dispatch(new ClickRecorded($existingClick));
                        } else {
                            // Add new click
                            $this->clickRepository->add($click);
                            $this->eventDispatcher->dispatch(new ClickRecorded($click));
                        }

                        ++$synced;

                        // Check if threshold reached after sync
                        $this->checkThresholds($channel, $synced);
                    } catch (\Throwable $e) {
                        ++$errors;
                        $this->logger->error('Error syncing individual click', [
                            'channel_id' => $channel->getId(),
                            'click_data' => $clickData,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }

                $this->logger->info('Synchronized clicks for channel', [
                    'channel_id' => $channel->getId(),
                    'channel_name' => $channel->getName(),
                    'bitlink' => $bitlink,
                    'clicks_synced' => count($clicksData),
                ]);
            } catch (\Throwable $e) {
                ++$errors;
                $this->logger->error('Error syncing channel', [
                    'channel_id' => $channel->getId(),
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        $this->logger->info('Bitly clicks synchronization completed', [
            'total_synced' => $synced,
            'total_errors' => $errors,
        ]);

        return [
            'synced' => $synced,
            'errors' => $errors,
        ];
    }

    /**
     * Check if channel has reached notable click thresholds.
     *
     * Thresholds: 1000, 5000, 10000, 50000, 100000, 500000, 1000000
     */
    private function checkThresholds($channel, int $newClicksCount): void
    {
        $thresholds = [1000, 5000, 10000, 50000, 100000, 500000, 1000000];

        // Calculate total clicks for this channel
        $totalClicks = $this->clickRepository->getTotalClicksByChannel($channel);

        // Check each threshold
        foreach ($thresholds as $threshold) {
            $previousTotal = $totalClicks - $newClicksCount;

            // Threshold was just crossed (previousTotal < threshold <= totalClicks)
            if ($previousTotal < $threshold && $totalClicks >= $threshold) {
                $this->eventDispatcher->dispatch(
                    new ClickThresholdReached(
                        $channel,
                        $threshold,
                        $totalClicks
                    )
                );

                $this->logger->info('Click threshold reached event dispatched', [
                    'channel_id' => $channel->getId(),
                    'threshold' => $threshold,
                    'total_clicks' => $totalClicks,
                ]);
            }
        }
    }
}
