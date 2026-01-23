<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\ApiPlatform\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Analytics\Domain\Model\Click;
use App\Analytics\Domain\Repository\ClickRepositoryInterface;
use App\CampaignManagement\Domain\Model\Campaign;
use App\CampaignManagement\Domain\Model\Channel;
use App\Analytics\Infrastructure\ApiPlatform\Dto\DashboardStats;
use App\Tenant\Domain\Model\Company;
use App\Tenant\Domain\Model\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * State Provider for dashboard global statistics.
 *
 * Statistics are filtered by company for regular users.
 * Super Admins see global statistics across all companies.
 */
final readonly class DashboardStatsProvider implements ProviderInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private Security $security,
        private ClickRepositoryInterface $clickRepository,
    ) {
    }

    /**
     * @param array<string, mixed> $uriVariables
     * @param array<string, mixed> $context
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): DashboardStats
    {
        $stats = new DashboardStats();

        /** @var User|null $user */
        $user = $this->security->getUser();
        $isSuperAdmin = $this->security->isGranted('OIDC_SUPER_ADMIN');

        // Get company filter
        $company = null;
        if (!$isSuperAdmin && $user instanceof User) {
            $company = $user->getCompany();
        }

        // Total campaigns
        $stats->totalCampaigns = $this->countCampaigns($company);
        $stats->activeCampaigns = $this->countCampaigns($company, 'active');

        // Total channels
        $stats->totalChannels = $this->countChannels($company);

        // Total clicks
        $stats->totalClicks = $this->getTotalClicks($company);

        // Total companies (only for super admins)
        if ($isSuperAdmin) {
            $stats->totalCompanies = $this->entityManager
                ->getRepository(Company::class)
                ->count([]);
        } else {
            $stats->totalCompanies = $company ? 1 : 0;
        }

        // Clicks by period
        $stats->clicksLast7Days = $this->getClicksForPeriod($company, 7);
        $stats->clicksLast30Days = $this->getClicksForPeriod($company, 30);

        // Calculate growth percentage (compare last 7 days to previous 7 days)
        $previousWeekClicks = $this->getClicksForPeriod($company, 14) - $stats->clicksLast7Days;
        if ($previousWeekClicks > 0) {
            $stats->clicksGrowthPercentage = round(
                (($stats->clicksLast7Days - $previousWeekClicks) / $previousWeekClicks) * 100,
                2
            );
        }

        // Clicks by day (last 30 days)
        $stats->clicksByDay = $this->getClicksByDay($company, 30);

        // Top countries
        $stats->topCountries = $this->getTopCountries($company, 5);

        // Top campaigns
        $stats->topCampaigns = $this->getTopCampaigns($company, 5);

        // Top channels
        $stats->topChannels = $this->getTopChannels($company, 5);

        return $stats;
    }

    private function countCampaigns(?Company $company, ?string $status = null): int
    {
        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('COUNT(c.id)')
            ->from(Campaign::class, 'c');

        if ($company) {
            $qb->andWhere('c.company = :company')
                ->setParameter('company', $company);
        }

        if ($status) {
            $qb->andWhere('c.status = :status')
                ->setParameter('status', $status);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    private function countChannels(?Company $company): int
    {
        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('COUNT(ch.id)')
            ->from(Channel::class, 'ch')
            ->join('ch.campaign', 'c');

        if ($company) {
            $qb->andWhere('c.company = :company')
                ->setParameter('company', $company);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    private function getTotalClicks(?Company $company): int
    {
        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('SUM(cl.count)')
            ->from(Click::class, 'cl')
            ->join('cl.channel', 'ch')
            ->join('ch.campaign', 'c');

        if ($company) {
            $qb->andWhere('c.company = :company')
                ->setParameter('company', $company);
        }

        return (int) ($qb->getQuery()->getSingleScalarResult() ?? 0);
    }

    private function getClicksForPeriod(?Company $company, int $days): int
    {
        $startDate = new \DateTimeImmutable("-{$days} days");

        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('SUM(cl.count)')
            ->from(Click::class, 'cl')
            ->join('cl.channel', 'ch')
            ->join('ch.campaign', 'c')
            ->andWhere('cl.clickedAt >= :startDate')
            ->setParameter('startDate', $startDate);

        if ($company) {
            $qb->andWhere('c.company = :company')
                ->setParameter('company', $company);
        }

        return (int) ($qb->getQuery()->getSingleScalarResult() ?? 0);
    }

    /**
     * @return array<array{date: string, clicks: int}>
     */
    private function getClicksByDay(?Company $company, int $days): array
    {
        $startDate = new \DateTimeImmutable("-{$days} days");

        $conn = $this->entityManager->getConnection();

        $sql = '
            SELECT DATE(cl.clicked_at) as date, SUM(cl.count) as clicks
            FROM clicks cl
            JOIN channels ch ON cl.channel_id = ch.id
            JOIN campaigns c ON ch.campaign_id = c.id
            WHERE cl.clicked_at >= :startDate
        ';

        $params = [
            'startDate' => $startDate->format('Y-m-d H:i:s'),
        ];

        if ($company) {
            $sql .= ' AND c.company_id = :companyId';
            $params['companyId'] = $company->getId();
        }

        $sql .= ' GROUP BY DATE(cl.clicked_at) ORDER BY DATE(cl.clicked_at) ASC';

        $results = $conn->fetchAllAssociative($sql, $params);

        return array_map(
            fn ($row) => [
                'date' => $row['date'],
                'clicks' => (int) $row['clicks'],
            ],
            $results
        );
    }

    /**
     * @return array<array{country: string, clicks: int}>
     */
    private function getTopCountries(?Company $company, int $limit): array
    {
        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('cl.country', 'SUM(cl.count) as clicks')
            ->from(Click::class, 'cl')
            ->join('cl.channel', 'ch')
            ->join('ch.campaign', 'c')
            ->where('cl.country IS NOT NULL')
            ->groupBy('cl.country')
            ->orderBy('clicks', 'DESC')
            ->setMaxResults($limit);

        if ($company) {
            $qb->andWhere('c.company = :company')
                ->setParameter('company', $company);
        }

        $results = $qb->getQuery()->getResult();

        return array_map(
            fn ($row) => [
                'country' => $row['country'],
                'clicks' => (int) $row['clicks'],
            ],
            $results
        );
    }

    /**
     * @return array<array{campaignId: int, campaignName: string, clicks: int, status: string}>
     */
    private function getTopCampaigns(?Company $company, int $limit): array
    {
        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('c.id as campaignId', 'c.name as campaignName', 'c.status', 'SUM(cl.count) as clicks')
            ->from(Click::class, 'cl')
            ->join('cl.channel', 'ch')
            ->join('ch.campaign', 'c')
            ->groupBy('c.id', 'c.name', 'c.status')
            ->orderBy('clicks', 'DESC')
            ->setMaxResults($limit);

        if ($company) {
            $qb->andWhere('c.company = :company')
                ->setParameter('company', $company);
        }

        $results = $qb->getQuery()->getResult();

        return array_map(
            fn ($row) => [
                'campaignId' => $row['campaignId'],
                'campaignName' => $row['campaignName'],
                'clicks' => (int) $row['clicks'],
                'status' => $row['status'],
            ],
            $results
        );
    }

    /**
     * @return array<array{channelId: int, channelName: string, campaignName: string, clicks: int}>
     */
    private function getTopChannels(?Company $company, int $limit): array
    {
        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('ch.id as channelId', 'ch.name as channelName', 'c.name as campaignName', 'SUM(cl.count) as clicks')
            ->from(Click::class, 'cl')
            ->join('cl.channel', 'ch')
            ->join('ch.campaign', 'c')
            ->groupBy('ch.id', 'ch.name', 'c.name')
            ->orderBy('clicks', 'DESC')
            ->setMaxResults($limit);

        if ($company) {
            $qb->andWhere('c.company = :company')
                ->setParameter('company', $company);
        }

        $results = $qb->getQuery()->getResult();

        return array_map(
            fn ($row) => [
                'channelId' => $row['channelId'],
                'channelName' => $row['channelName'],
                'campaignName' => $row['campaignName'],
                'clicks' => (int) $row['clicks'],
            ],
            $results
        );
    }
}
