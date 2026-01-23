<?php

declare(strict_types=1);

namespace App\Command;

use App\CampaignManagement\Domain\Model\Campaign;
use App\CampaignManagement\Domain\Model\Channel;
use App\Analytics\Domain\Model\Click;
use App\Analytics\Domain\Model\SyncLog;
use App\Settings\Infrastructure\Doctrine\Repository\SettingsRepository;
use App\Service\BitlyService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Commande de synchronisation des clics depuis Bitly.
 *
 * Usage:
 *   php bin/console bitly:sync                    # Synchronise toutes les campagnes
 *   php bin/console bitly:sync --campaign=123     # Synchronise une campagne spécifique
 *   php bin/console bitly:sync --days=30          # Synchronise les 30 derniers jours
 *   php bin/console bitly:sync --all              # Synchronise tout l'historique (-1)
 */
#[AsCommand(
    name: 'bitly:sync',
    description: 'Synchronise les clics depuis Bitly vers la base de données locale',
)]
final class BitlySyncCommand extends Command
{
    public function __construct(
        private readonly BitlyService $bitlyService,
        private readonly EntityManagerInterface $entityManager,
        private readonly SettingsRepository $settingsRepository,
        private readonly ?LoggerInterface $logger = null,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('campaign', InputArgument::OPTIONAL, 'ID de la campagne à synchroniser (optionnel)')
            ->addOption('days', 'd', InputOption::VALUE_REQUIRED, 'Nombre de jours à synchroniser', '120')
            ->addOption('all', 'a', InputOption::VALUE_NONE, 'Synchroniser tout l\'historique disponible')
            ->setHelp(<<<'HELP'
                Cette commande synchronise les statistiques de clics depuis l'API Bitly vers la base de données locale.

                Par défaut, elle synchronise les 120 derniers jours (limite de rétention Bitly) pour toutes les campagnes.

                Exemples:
                  <info>php bin/console bitly:sync</info>
                  Synchronise toutes les campagnes (120 derniers jours)

                  <info>php bin/console bitly:sync --campaign=5</info>
                  Synchronise uniquement la campagne avec l'ID 5

                  <info>php bin/console bitly:sync --days=30</info>
                  Synchronise les 30 derniers jours pour toutes les campagnes

                  <info>php bin/console bitly:sync --all</info>
                  Synchronise tout l'historique disponible
                HELP
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // Récupérer les settings pour la clé API Bitly
        $settings = $this->settingsRepository->getInstance();

        if (!$settings->getBitlyApiKey()) {
            $io->error('Clé API Bitly non configurée. Veuillez configurer les settings d\'abord.');

            return Command::FAILURE;
        }

        $apiKey = $settings->getBitlyApiKey();

        // Récupérer les paramètres
        $campaignId = $input->getArgument('campaign');
        $days = $input->getOption('all') ? -1 : (int) $input->getOption('days');

        $io->title('Synchronisation Bitly');
        $io->text(\sprintf(
            'Synchronisation des %s pour %s',
            $days === -1 ? 'tout l\'historique' : "{$days} derniers jours",
            $campaignId ? "la campagne #{$campaignId}" : 'toutes les campagnes'
        ));

        // Récupérer les campagnes à synchroniser
        $campaigns = $this->getCampaigns($campaignId);

        if (empty($campaigns)) {
            $io->warning('Aucune campagne à synchroniser.');

            return Command::SUCCESS;
        }

        $io->progressStart(\count($campaigns));

        // Create SyncLog to track this sync
        $syncLog = new SyncLog();
        $syncLog->setType(SyncLog::TYPE_SCHEDULED);
        $syncLog->setStatus(SyncLog::STATUS_RUNNING);
        $syncLog->setDays($days);
        if ($campaignId !== null) {
            $syncLog->setCampaign($campaigns[0]);
        }
        $this->entityManager->persist($syncLog);
        $this->entityManager->flush();

        $totalSynced = 0;
        $totalErrors = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $channelDetails = [];

        foreach ($campaigns as $campaign) {
            $result = $this->syncCampaign($campaign, $apiKey, $days, $io);
            $totalSynced += $result['synced'];
            $totalErrors += $result['errors'];
            $totalInserted += $result['inserted'];
            $totalUpdated += $result['updated'];
            if (!empty($result['channels'])) {
                $channelDetails = array_merge($channelDetails, $result['channels']);
            }

            $io->progressAdvance();
        }

        $io->progressFinish();

        // Update SyncLog
        $syncLog->setChannelsSynced($totalSynced);
        $syncLog->setChannelsErrors($totalErrors);
        $syncLog->setClicksInserted($totalInserted);
        $syncLog->setClicksUpdated($totalUpdated);
        $syncLog->setDetails(['channels' => $channelDetails]);
        $syncLog->markAsCompleted();
        $this->entityManager->flush();

        $io->success(\sprintf(
            'Synchronisation terminée : %d campagne(s), %d canal/canaux synchronisé(s), %d erreur(s), %d clics insérés, %d mis à jour',
            \count($campaigns),
            $totalSynced,
            $totalErrors,
            $totalInserted,
            $totalUpdated
        ));

        return Command::SUCCESS;
    }

    /**
     * @return array<Campaign>
     */
    private function getCampaigns(?string $campaignId): array
    {
        $repository = $this->entityManager->getRepository(Campaign::class);

        if ($campaignId) {
            $campaign = $repository->find($campaignId);

            return $campaign ? [$campaign] : [];
        }

        return $repository->findAll();
    }

    /**
     * @return array{synced: int, errors: int, inserted: int, updated: int, channels: array}
     */
    private function syncCampaign(Campaign $campaign, string $apiKey, int $days, SymfonyStyle $io): array
    {
        $synced = 0;
        $errors = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $channelResults = [];

        $io->section(\sprintf('Campagne: %s (ID: %d)', $campaign->getName(), $campaign->getId()));

        // Fetch channels via DQL to avoid lazy-loading issues
        $channels = $this->getChannelsForCampaign($campaign);

        foreach ($channels as $channel) {
            if (!$channel->getBitlink()) {
                $io->text(\sprintf('  ⚠ Canal "%s" sans Bitlink, ignoré', $channel->getName()));
                continue;
            }

            try {
                $result = $this->syncChannel($channel, $apiKey, $days, $io);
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
                $io->error(\sprintf('  ✗ Erreur canal "%s": %s', $channel->getName(), $e->getMessage()));
                $this->logger?->error('Bitly sync error for channel', [
                    'channel_id' => $channel->getId(),
                    'bitlink' => $channel->getBitlink(),
                    'error' => $e->getMessage(),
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
     * @return array{inserted: int, updated: int}
     */
    private function syncChannel(Channel $channel, string $apiKey, int $days, SymfonyStyle $io): array
    {
        $bitlink = $channel->getBitlink();

        // Récupérer les statistiques de clics
        $clickStats = $this->bitlyService->getClickStats($bitlink, $apiKey, 'day', $days);

        if (empty($clickStats['clicks'])) {
            $io->text(\sprintf('  ℹ Canal "%s": 0 clic', $channel->getName()));

            return ['inserted' => 0, 'updated' => 0];
        }

        // Récupérer les statistiques par pays
        $clicksByCountry = $this->bitlyService->getClicksByCountry($bitlink, $apiKey, 'day', $days);

        // Créer un map date => pays => clics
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

        $io->text(\sprintf(
            '  ✓ Canal "%s": %d nouveau(x) clic(s), %d mis à jour',
            $channel->getName(),
            $clicksInserted,
            $clicksUpdated
        ));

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
