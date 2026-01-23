<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\ApiPlatform\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Analytics\Domain\Model\Click;
use App\Analytics\Domain\Repository\ClickRepositoryInterface;
use App\CampaignManagement\Domain\Model\Channel;
use App\Analytics\Infrastructure\ApiPlatform\Dto\ChannelStats;
use App\Tenant\Domain\Model\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * State Provider for detailed channel statistics.
 */
final readonly class ChannelStatsProvider implements ProviderInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ClickRepositoryInterface $clickRepository,
        private Security $security,
    ) {
    }

    /**
     * @param array<string, mixed> $uriVariables
     * @param array<string, mixed> $context
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ChannelStats
    {
        $channelId = (int) $uriVariables['id'];

        /** @var Channel|null $channel */
        $channel = $this->entityManager->getRepository(Channel::class)->find($channelId);

        if (!$channel) {
            throw new NotFoundHttpException('Channel not found');
        }

        // Tenant isolation: check if user's company matches channel's campaign's company
        /** @var User|null $user */
        $user = $this->security->getUser();
        $isSuperAdmin = $this->security->isGranted('OIDC_SUPER_ADMIN');

        if (!$isSuperAdmin && $user instanceof User) {
            $campaign = $channel->getCampaign();
            if ($campaign && $campaign->getCompany() !== $user->getCompany()) {
                throw new NotFoundHttpException('Channel not found');
            }
        }

        $stats = new ChannelStats();
        $stats->id = 'channel-stats-'.$channel->getId();
        $stats->channelId = $channel->getId();
        $stats->channelName = $channel->getName();
        $stats->bitlink = $channel->getBitlink();
        $stats->targetUrl = $channel->getTargetUrl();
        $stats->campaignId = $channel->getCampaign()?->getId();
        $stats->campaignName = $channel->getCampaign()?->getName();

        // Total clicks via repository
        $stats->totalClicks = $this->clickRepository->getTotalClicksByChannel($channel);

        // Clicks by period
        $stats->clicksLast7Days = $this->getClicksForPeriod($channel, 7);
        $stats->clicksLast30Days = $this->getClicksForPeriod($channel, 30);

        // Average clicks per day (last 30 days)
        $stats->averageClicksPerDay = $stats->clicksLast30Days > 0
            ? round($stats->clicksLast30Days / 30, 2)
            : 0.0;

        // Calculate growth percentage (compare last 7 days to previous 7 days)
        $previousWeekClicks = $this->getClicksForPeriod($channel, 14) - $stats->clicksLast7Days;
        if ($previousWeekClicks > 0) {
            $stats->clicksGrowthPercentage = round(
                (($stats->clicksLast7Days - $previousWeekClicks) / $previousWeekClicks) * 100,
                2
            );
        }

        // Clicks by day (last 30 days)
        $startDate = new \DateTimeImmutable('-30 days');
        $endDate = new \DateTimeImmutable();
        $stats->clicksByDay = $this->clickRepository->getDailyClicksForChannel($channel, $startDate, $endDate);

        // Top countries
        $stats->topCountries = $this->getTopCountries($channel, 10);

        // First and last click dates
        $clickDates = $this->getClickDateRange($channel);
        $stats->firstClickDate = $clickDates['first'];
        $stats->lastClickDate = $clickDates['last'];

        return $stats;
    }

    private function getClicksForPeriod(Channel $channel, int $days): int
    {
        $startDate = new \DateTimeImmutable("-{$days} days");

        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('SUM(c.count) as total')
            ->from(Click::class, 'c')
            ->where('c.channel = :channel')
            ->andWhere('c.clickedAt >= :startDate')
            ->setParameter('channel', $channel)
            ->setParameter('startDate', $startDate);

        return (int) ($qb->getQuery()->getSingleScalarResult() ?? 0);
    }

    /**
     * @return array<array{country: string, clicks: int, percentage: float}>
     */
    private function getTopCountries(Channel $channel, int $limit): array
    {
        $results = $this->clickRepository->getClicksByCountryForChannel($channel);

        // Limit results
        $results = array_slice($results, 0, $limit);

        // Calculate total for percentages
        $total = array_sum(array_column($results, 'total'));

        return array_map(
            fn ($row) => [
                'country' => $row['country'],
                'clicks' => (int) $row['total'],
                'percentage' => $total > 0 ? round(((int) $row['total'] / $total) * 100, 2) : 0.0,
            ],
            $results
        );
    }

    /**
     * @return array{first: \DateTimeImmutable|null, last: \DateTimeImmutable|null}
     */
    private function getClickDateRange(Channel $channel): array
    {
        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('MIN(c.clickedAt) as firstClick', 'MAX(c.clickedAt) as lastClick')
            ->from(Click::class, 'c')
            ->where('c.channel = :channel')
            ->setParameter('channel', $channel);

        $result = $qb->getQuery()->getSingleResult();

        return [
            'first' => $result['firstClick'] ? new \DateTimeImmutable($result['firstClick']) : null,
            'last' => $result['lastClick'] ? new \DateTimeImmutable($result['lastClick']) : null,
        ];
    }
}
