<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\ApiPlatform\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Analytics\Domain\Model\Click;
use App\Analytics\Domain\Repository\ClickRepositoryInterface;
use App\CampaignManagement\Domain\Model\Campaign;
use App\CampaignManagement\Domain\Model\Channel;
use App\Analytics\Infrastructure\ApiPlatform\Dto\CampaignStats;
use App\Tenant\Domain\Model\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * State Provider for campaign statistics.
 */
final readonly class CampaignStatsProvider implements ProviderInterface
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
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): CampaignStats
    {
        $campaignId = (int) $uriVariables['id'];

        /** @var Campaign|null $campaign */
        $campaign = $this->entityManager->getRepository(Campaign::class)->find($campaignId);

        if (!$campaign) {
            throw new NotFoundHttpException('Campaign not found');
        }

        // Tenant isolation: check if user's company matches campaign's company
        /** @var User|null $user */
        $user = $this->security->getUser();
        $isSuperAdmin = $this->security->isGranted('OIDC_SUPER_ADMIN');

        if (!$isSuperAdmin && $user instanceof User) {
            if ($campaign->getCompany() !== $user->getCompany()) {
                throw new NotFoundHttpException('Campaign not found');
            }
        }

        $stats = new CampaignStats();
        $stats->id = 'campaign-stats-'.$campaign->getId();
        $stats->campaignId = $campaign->getId();
        $stats->campaignName = $campaign->getName();

        // Get total channels count via DQL
        $stats->totalChannels = $this->countChannels($campaign);

        // Get total clicks via repository
        $stats->totalClicks = $this->clickRepository->getTotalClicksByCampaign($campaign);

        $stats->averageClicksPerChannel = $stats->totalChannels > 0
            ? round($stats->totalClicks / $stats->totalChannels, 2)
            : 0.0;

        // Calculate clicks by time period
        $stats->clicksLast7Days = $this->getClicksForPeriod($campaign, 7);
        $stats->clicksLast30Days = $this->getClicksForPeriod($campaign, 30);

        // Get clicks by day (last 30 days)
        $stats->clicksByDay = $this->getClicksByDay($campaign, 30);

        // Get top countries
        $stats->topCountries = $this->getTopCountries($campaign, 10);

        // Get top channels via DQL
        $stats->topChannels = $this->getTopChannels($campaign, 10);

        return $stats;
    }

    private function countChannels(Campaign $campaign): int
    {
        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('COUNT(ch.id)')
            ->from(Channel::class, 'ch')
            ->where('ch.campaign = :campaign')
            ->setParameter('campaign', $campaign);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    private function getClicksForPeriod(Campaign $campaign, int $days): int
    {
        $startDate = new \DateTimeImmutable("-{$days} days");

        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('SUM(c.count) as total')
            ->from(Click::class, 'c')
            ->join('c.channel', 'ch')
            ->join('ch.campaign', 'ca')
            ->where('ca.id = :campaignId')
            ->andWhere('c.clickedAt >= :startDate')
            ->setParameter('campaignId', $campaign->getId())
            ->setParameter('startDate', $startDate);

        $result = $qb->getQuery()->getSingleScalarResult();

        return (int) ($result ?? 0);
    }

    /**
     * @return array<array{date: string, clicks: int}>
     */
    private function getClicksByDay(Campaign $campaign, int $days): array
    {
        $startDate = new \DateTimeImmutable("-{$days} days");
        $endDate = new \DateTimeImmutable();

        return $this->clickRepository->getDailyClicksForCampaign($campaign, $startDate, $endDate);
    }

    /**
     * @return array<array{country: string, clicks: int, percentage: float}>
     */
    private function getTopCountries(Campaign $campaign, int $limit): array
    {
        $results = $this->clickRepository->getClicksByCountryForCampaign($campaign);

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
     * @return array<array{channelId: int, channelName: string, clicks: int, percentage: float}>
     */
    private function getTopChannels(Campaign $campaign, int $limit): array
    {
        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('ch.id as channelId', 'ch.name as channelName', 'SUM(c.count) as clicks')
            ->from(Click::class, 'c')
            ->join('c.channel', 'ch')
            ->where('ch.campaign = :campaign')
            ->groupBy('ch.id', 'ch.name')
            ->orderBy('clicks', 'DESC')
            ->setMaxResults($limit)
            ->setParameter('campaign', $campaign);

        $results = $qb->getQuery()->getResult();

        // Calculate total for percentages
        $totalClicks = $this->clickRepository->getTotalClicksByCampaign($campaign);

        return array_map(
            fn ($row) => [
                'channelId' => $row['channelId'],
                'channelName' => $row['channelName'],
                'clicks' => (int) $row['clicks'],
                'percentage' => $totalClicks > 0 ? round(((int) $row['clicks'] / $totalClicks) * 100, 2) : 0.0,
            ],
            $results
        );
    }
}
