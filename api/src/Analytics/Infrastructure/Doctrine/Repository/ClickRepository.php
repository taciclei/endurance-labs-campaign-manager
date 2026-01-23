<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\Doctrine\Repository;

use App\Analytics\Domain\Model\Click;
use App\Analytics\Domain\Model\ClickInterface;
use App\Analytics\Domain\Repository\ClickRepositoryInterface;
use App\CampaignManagement\Domain\Model\CampaignInterface;
use App\CampaignManagement\Domain\Model\ChannelInterface;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;

/**
 * Doctrine implementation of ClickRepositoryInterface.
 *
 * Provides analytics queries for click data aggregation.
 * Extends Sylius EntityRepository for standard CRUD operations.
 */
final class ClickRepository extends EntityRepository implements ClickRepositoryInterface
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct($entityManager, $entityManager->getClassMetadata(Click::class));
    }

    /**
     * @return array<ClickInterface>
     */
    public function findByChannel(ChannelInterface $channel): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.channel = :channel')
            ->setParameter('channel', $channel)
            ->orderBy('c.clickedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<ClickInterface>
     */
    public function findByChannelAndDateRange(
        ChannelInterface $channel,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate
    ): array {
        return $this->createQueryBuilder('c')
            ->where('c.channel = :channel')
            ->andWhere('c.clickedAt >= :startDate')
            ->andWhere('c.clickedAt <= :endDate')
            ->setParameter('channel', $channel)
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('c.clickedAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<ClickInterface>
     */
    public function findByCampaignAndDateRange(
        CampaignInterface $campaign,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate
    ): array {
        return $this->createQueryBuilder('c')
            ->innerJoin('c.channel', 'ch')
            ->where('ch.campaign = :campaign')
            ->andWhere('c.clickedAt >= :startDate')
            ->andWhere('c.clickedAt <= :endDate')
            ->setParameter('campaign', $campaign)
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('c.clickedAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function getTotalClicksByChannel(ChannelInterface $channel): int
    {
        $result = $this->createQueryBuilder('c')
            ->select('SUM(c.count)')
            ->where('c.channel = :channel')
            ->setParameter('channel', $channel)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) ($result ?? 0);
    }

    public function getTotalClicksByCampaign(CampaignInterface $campaign): int
    {
        $result = $this->createQueryBuilder('c')
            ->select('SUM(c.count)')
            ->innerJoin('c.channel', 'ch')
            ->where('ch.campaign = :campaign')
            ->setParameter('campaign', $campaign)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) ($result ?? 0);
    }

    /**
     * @return array<array{country: string|null, total: int}>
     */
    public function getClicksByCountryForChannel(
        ChannelInterface $channel,
        ?\DateTimeImmutable $startDate = null,
        ?\DateTimeImmutable $endDate = null
    ): array {
        $qb = $this->createQueryBuilder('c')
            ->select('c.country, SUM(c.count) as total')
            ->where('c.channel = :channel')
            ->setParameter('channel', $channel)
            ->groupBy('c.country')
            ->orderBy('total', 'DESC');

        if ($startDate !== null) {
            $qb->andWhere('c.clickedAt >= :startDate')
                ->setParameter('startDate', $startDate);
        }

        if ($endDate !== null) {
            $qb->andWhere('c.clickedAt <= :endDate')
                ->setParameter('endDate', $endDate);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<array{country: string|null, total: int}>
     */
    public function getClicksByCountryForCampaign(
        CampaignInterface $campaign,
        ?\DateTimeImmutable $startDate = null,
        ?\DateTimeImmutable $endDate = null
    ): array {
        $qb = $this->createQueryBuilder('c')
            ->select('c.country, SUM(c.count) as total')
            ->innerJoin('c.channel', 'ch')
            ->where('ch.campaign = :campaign')
            ->setParameter('campaign', $campaign)
            ->groupBy('c.country')
            ->orderBy('total', 'DESC');

        if ($startDate !== null) {
            $qb->andWhere('c.clickedAt >= :startDate')
                ->setParameter('startDate', $startDate);
        }

        if ($endDate !== null) {
            $qb->andWhere('c.clickedAt <= :endDate')
                ->setParameter('endDate', $endDate);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<array{date: string, total: int}>
     */
    public function getDailyClicksForChannel(
        ChannelInterface $channel,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate
    ): array {
        // Get all clicks for the channel in the date range
        $clicks = $this->createQueryBuilder('c')
            ->select('c.clickedAt, c.count')
            ->where('c.channel = :channel')
            ->andWhere('c.clickedAt >= :startDate')
            ->andWhere('c.clickedAt <= :endDate')
            ->setParameter('channel', $channel)
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('c.clickedAt', 'ASC')
            ->getQuery()
            ->getResult();

        // Group by date in PHP
        $grouped = [];
        foreach ($clicks as $click) {
            $date = $click['clickedAt']->format('Y-m-d');
            if (!isset($grouped[$date])) {
                $grouped[$date] = ['date' => $date, 'total' => 0];
            }
            $grouped[$date]['total'] += $click['count'];
        }

        return array_values($grouped);
    }

    /**
     * @return array<array{date: string, total: int}>
     */
    public function getDailyClicksForCampaign(
        CampaignInterface $campaign,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate
    ): array {
        // Get all clicks for the campaign in the date range
        $clicks = $this->createQueryBuilder('c')
            ->select('c.clickedAt, c.count')
            ->innerJoin('c.channel', 'ch')
            ->where('ch.campaign = :campaign')
            ->andWhere('c.clickedAt >= :startDate')
            ->andWhere('c.clickedAt <= :endDate')
            ->setParameter('campaign', $campaign)
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('c.clickedAt', 'ASC')
            ->getQuery()
            ->getResult();

        // Group by date in PHP
        $grouped = [];
        foreach ($clicks as $click) {
            $date = $click['clickedAt']->format('Y-m-d');
            if (!isset($grouped[$date])) {
                $grouped[$date] = ['date' => $date, 'total' => 0];
            }
            $grouped[$date]['total'] += $click['count'];
        }

        return array_values($grouped);
    }
}
