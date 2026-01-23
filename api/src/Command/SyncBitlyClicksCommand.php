<?php

declare(strict_types=1);

namespace App\Command;

use App\Analytics\Application\Command\SyncClicksFromBitly\SyncClicksFromBitlyCommand as SyncCommand;
use App\Analytics\Application\Command\SyncClicksFromBitly\SyncClicksFromBitlyHandler;
use App\CampaignManagement\Domain\Repository\ChannelRepositoryInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Symfony Console Command to synchronize click data from Bitly API.
 *
 * This command can be run manually or via cron job to sync Bitly click statistics
 * into the local database for long-term storage (beyond Bitly's 120-day retention).
 *
 * Usage:
 *   php bin/console app:sync-bitly-clicks                    # Sync all channels for last 30 days
 *   php bin/console app:sync-bitly-clicks --channel-id=123   # Sync specific channel
 *   php bin/console app:sync-bitly-clicks --days=7           # Sync last 7 days
 *   php bin/console app:sync-bitly-clicks --start-date=2024-01-01 --end-date=2024-01-31
 */
#[AsCommand(
    name: 'app:sync-bitly-clicks',
    description: 'Synchronize click statistics from Bitly API to local database',
)]
final class SyncBitlyClicksCommand extends Command
{
    public function __construct(
        private readonly SyncClicksFromBitlyHandler $handler,
        private readonly ChannelRepositoryInterface $channelRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                'channel-id',
                'c',
                InputOption::VALUE_OPTIONAL,
                'Sync only a specific channel by ID'
            )
            ->addOption(
                'days',
                'd',
                InputOption::VALUE_OPTIONAL,
                'Number of days to sync backwards from today (default: 30)',
                30
            )
            ->addOption(
                'start-date',
                's',
                InputOption::VALUE_OPTIONAL,
                'Start date for sync (format: YYYY-MM-DD)'
            )
            ->addOption(
                'end-date',
                null,
                InputOption::VALUE_OPTIONAL,
                'End date for sync (format: YYYY-MM-DD, default: today)'
            )
            ->setHelp(<<<'HELP'
The <info>app:sync-bitly-clicks</info> command synchronizes click statistics from Bitly API.

<comment>Examples:</comment>

  # Sync all channels for the last 30 days
  <info>php bin/console app:sync-bitly-clicks</info>

  # Sync all channels for the last 7 days
  <info>php bin/console app:sync-bitly-clicks --days=7</info>

  # Sync a specific channel
  <info>php bin/console app:sync-bitly-clicks --channel-id=123</info>

  # Sync with custom date range
  <info>php bin/console app:sync-bitly-clicks --start-date=2024-01-01 --end-date=2024-01-31</info>

<comment>Recommended cron job setup:</comment>
  <info>0 */6 * * * php /path/to/bin/console app:sync-bitly-clicks --days=1</info>
HELP
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Bitly Clicks Synchronization');

        // Parse date options
        $startDate = $this->parseStartDate($input, $io);
        $endDate = $this->parseEndDate($input);

        if ($startDate === null || $endDate === null) {
            return Command::FAILURE;
        }

        // Determine channel to sync
        $channel = null;
        $channelId = $input->getOption('channel-id');

        if ($channelId !== null) {
            $channel = $this->channelRepository->find((int) $channelId);

            if ($channel === null) {
                $io->error(\sprintf('Channel with ID %d not found', $channelId));

                return Command::FAILURE;
            }

            $io->info(\sprintf('Syncing channel: %s (ID: %d)', $channel->getName(), $channel->getId()));
        } else {
            $io->info('Syncing all channels with Bitlinks');
        }

        $io->info(\sprintf(
            'Date range: %s to %s',
            $startDate->format('Y-m-d'),
            $endDate->format('Y-m-d')
        ));

        // Create and execute command
        $command = $channel !== null
            ? SyncCommand::forChannel($channel, $startDate, $endDate)
            : SyncCommand::forAllChannels($startDate, $endDate);

        $io->section('Synchronizing...');

        try {
            $result = ($this->handler)($command);

            $io->success(\sprintf(
                'Synchronization completed: %d clicks synced, %d errors',
                $result['synced'],
                $result['errors']
            ));

            if ($result['errors'] > 0) {
                $io->warning('Some errors occurred during synchronization. Check logs for details.');

                return Command::FAILURE;
            }

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $io->error(\sprintf('Synchronization failed: %s', $e->getMessage()));

            if ($output->isVerbose()) {
                $io->block($e->getTraceAsString(), null, 'fg=red');
            }

            return Command::FAILURE;
        }
    }

    private function parseStartDate(InputInterface $input, SymfonyStyle $io): ?\DateTimeImmutable
    {
        $startDateString = $input->getOption('start-date');

        if ($startDateString !== null) {
            try {
                return new \DateTimeImmutable($startDateString);
            } catch (\Exception $e) {
                $io->error(\sprintf('Invalid start date format: %s', $startDateString));

                return null;
            }
        }

        // Use --days option
        $days = (int) $input->getOption('days');

        return (new \DateTimeImmutable())->modify(\sprintf('-%d days', $days));
    }

    private function parseEndDate(InputInterface $input): ?\DateTimeImmutable
    {
        $endDateString = $input->getOption('end-date');

        if ($endDateString !== null) {
            try {
                return new \DateTimeImmutable($endDateString);
            } catch (\Exception) {
                return null;
            }
        }

        return new \DateTimeImmutable();
    }
}
