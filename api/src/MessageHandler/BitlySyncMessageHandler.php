<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\CampaignManagement\Domain\Model\Campaign;
use App\CampaignManagement\Domain\Model\Channel;
use App\Analytics\Domain\Model\Click;
use App\Analytics\Domain\Model\SyncLog;
use App\Message\BitlySyncMessage;
use App\Settings\Infrastructure\Doctrine\Repository\SettingsRepository;
use App\Service\BitlyService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Handler pour la synchronisation périodique des clics Bitly.
 *
 * Note: This handler can be called directly from BitlySyncProcessor or scheduled via cron.
 * If Symfony Messenger is installed, add #[AsMessageHandler] attribute to enable async processing.
 */
final readonly class BitlySyncMessageHandler
{
    public function __construct(
        private BitlyService $bitlyService,
        private EntityManagerInterface $entityManager,
        private SettingsRepository $settingsRepository,
        private ?LoggerInterface $logger = null,
    ) {
    }

    public function __invoke(BitlySyncMessage $message): void
    {
        $this->logger?->info('Bitly sync started', [
            'campaign_id' => $message->campaignId,
            'days' => $message->days,
        ]);

        // Create sync log
        $syncLog = new SyncLog();
        $syncLog->setType($message->isScheduled ? SyncLog::TYPE_SCHEDULED : SyncLog::TYPE_MANUAL);
        $syncLog->setStatus(SyncLog::STATUS_RUNNING);
        $syncLog->setDays($message->days);

        // Récupérer la clé API
        $settings = $this->settingsRepository->getInstance();

        if (!$settings->getBitlyApiKey()) {
            $this->logger?->warning('Bitly API key not configured, sync aborted');
            $syncLog->markAsFailed('Bitly API key not configured');
            $this->entityManager->persist($syncLog);
            $this->entityManager->flush();

            return;
        }

        $apiKey = $settings->getBitlyApiKey();

        // Récupérer les campagnes
        $campaigns = $this->getCampaigns($message->campaignId);

        if ($message->campaignId && !empty($campaigns)) {
            $syncLog->setCampaign($campaigns[0]);
        }

        $this->entityManager->persist($syncLog);
        $this->entityManager->flush();

        $totalSynced = 0;
        $totalErrors = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $channelDetails = [];

        try {
            foreach ($campaigns as $campaign) {
                $result = $this->syncCampaign($campaign, $apiKey, $message->days);
                $totalSynced += $result['synced'];
                $totalErrors += $result['errors'];
                $totalInserted += $result['inserted'];
                $totalUpdated += $result['updated'];

                if (!empty($result['channels'])) {
                    $channelDetails = array_merge($channelDetails, $result['channels']);
                }
            }

            $syncLog->setChannelsSynced($totalSynced);
            $syncLog->setChannelsErrors($totalErrors);
            $syncLog->setClicksInserted($totalInserted);
            $syncLog->setClicksUpdated($totalUpdated);
            $syncLog->setDetails(['channels' => $channelDetails]);
            $syncLog->markAsCompleted();
        } catch (\Exception $e) {
            $syncLog->setChannelsSynced($totalSynced);
            $syncLog->setChannelsErrors($totalErrors + 1);
            $syncLog->markAsFailed($e->getMessage());
            $this->logger?->error('Bitly sync failed', [
                'error' => $e->getMessage(),
            ]);
        }

        $this->entityManager->flush();

        $this->logger?->info('Bitly sync completed', [
            'campaigns' => \count($campaigns),
            'channels_synced' => $totalSynced,
            'errors' => $totalErrors,
            'clicks_inserted' => $totalInserted,
            'clicks_updated' => $totalUpdated,
        ]);
    }

    /**
     * @return array<Campaign>
     */
    private function getCampaigns(?int $campaignId): array
    {
        $repository = $this->entityManager->getRepository(Campaign::class);

        if ($campaignId) {
            $campaign = $repository->find($campaignId);

            return $campaign ? [$campaign] : [];
        }

        return $repository->findAll();
    }

    /**
     * @return array<Channel>
     */
    private function getChannelsForCampaign(Campaign $campaign): array
    {
        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('ch')
            ->from(Channel::class, 'ch')
            ->where('ch.campaign = :campaign')
            ->setParameter('campaign', $campaign);

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array{synced: int, errors: int, inserted: int, updated: int, channels: array}
     */
    private function syncCampaign(Campaign $campaign, string $apiKey, int $days): array
    {
        $synced = 0;
        $errors = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $channelResults = [];

        // Fetch channels via DQL to avoid lazy-loading issues
        $channels = $this->getChannelsForCampaign($campaign);

        foreach ($channels as $channel) {
            if (!$channel->getBitlink()) {
                continue;
            }

            try {
                $result = $this->syncChannel($channel, $apiKey, $days);
                ++$synced;
                $totalInserted += $result['inserted'];
                $totalUpdated += $result['updated'];
                $channelResults[] = [
                    'channelId' => $channel->getId(),
                    'channelName' => $channel->getName(),
                    'bitlink' => $channel->getBitlink(),
                    'status' => 'success',
                    'inserted' => $result['inserted'],
                    'updated' => $result['updated'],
                ];
            } catch (\Exception $e) {
                ++$errors;
                $channelResults[] = [
                    'channelId' => $channel->getId(),
                    'channelName' => $channel->getName(),
                    'bitlink' => $channel->getBitlink(),
                    'status' => 'error',
                    'error' => $e->getMessage(),
                ];
                $this->logger?->error('Bitly sync error for channel', [
                    'channel_id' => $channel->getId(),
                    'bitlink' => $channel->getBitlink(),
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        return [
            'synced' => $synced,
            'errors' => $errors,
            'inserted' => $totalInserted,
            'updated' => $totalUpdated,
            'channels' => $channelResults,
        ];
    }

    /**
     * @return array{inserted: int, updated: int}
     */
    private function syncChannel(Channel $channel, string $apiKey, int $days): array
    {
        $bitlink = $channel->getBitlink();

        // Récupérer les statistiques de clics
        $clickStats = $this->bitlyService->getClickStats($bitlink, $apiKey, 'day', $days);

        if (empty($clickStats['clicks'])) {
            return ['inserted' => 0, 'updated' => 0];
        }

        // Récupérer les statistiques par pays
        $clicksByCountry = $this->bitlyService->getClicksByCountry($bitlink, $apiKey, 'day', $days);

        // Créer un map pays => clics
        $countryMap = [];
        foreach ($clicksByCountry as $countryData) {
            $countryMap[$countryData['country']] = $countryData['clicks'];
        }

        $clicksInserted = 0;
        $clicksUpdated = 0;

        // Synchroniser les clics
        foreach ($clickStats['clicks'] as $clickData) {
            $date = new \DateTimeImmutable($clickData['date']);
            $totalClicks = $clickData['clicks'];

            if ($totalClicks === 0) {
                continue;
            }

            // Si on a des données par pays, on les utilise
            if (!empty($countryMap)) {
                foreach ($countryMap as $country => $clicks) {
                    $this->upsertClick($channel, $date, $country, $clicks, $clicksInserted, $clicksUpdated);
                }
            } else {
                // Sinon, on crée un clic sans pays
                $this->upsertClick($channel, $date, null, $totalClicks, $clicksInserted, $clicksUpdated);
            }
        }

        $this->entityManager->flush();

        $this->logger?->debug('Channel synced', [
            'channel_id' => $channel->getId(),
            'bitlink' => $bitlink,
            'clicks_inserted' => $clicksInserted,
            'clicks_updated' => $clicksUpdated,
        ]);

        return ['inserted' => $clicksInserted, 'updated' => $clicksUpdated];
    }

    private function upsertClick(
        Channel $channel,
        \DateTimeImmutable $date,
        ?string $country,
        int $count,
        int &$inserted,
        int &$updated,
    ): void {
        $clickRepository = $this->entityManager->getRepository(Click::class);

        // Chercher un clic existant
        $click = $clickRepository->findOneBy([
            'channel' => $channel,
            'clickedAt' => $date,
            'country' => $country,
        ]);

        if ($click) {
            // Mise à jour si le count a changé
            if ($click->getCount() !== $count) {
                $click->setCount($count);
                ++$updated;
            }
        } else {
            // Création
            $click = new Click();
            $click->setChannel($channel);
            $click->setClickedAt($date);
            $click->setCountry($country);
            $click->setCount($count);
            $this->entityManager->persist($click);
            ++$inserted;
        }
    }
}
