<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\Doctrine\Repository;

use App\Analytics\Domain\Model\SyncLog;
use App\Analytics\Domain\Model\SyncLogInterface;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;

/**
 * @extends EntityRepository<SyncLog>
 */
final class SyncLogRepository extends EntityRepository
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct($entityManager, $entityManager->getClassMetadata(SyncLog::class));
    }

    /**
     * Find recent sync logs ordered by started date.
     *
     * @return SyncLogInterface[]
     */
    public function findRecent(int $limit = 50): array
    {
        return $this->createQueryBuilder('sl')
            ->orderBy('sl.startedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find sync logs by status.
     *
     * @return SyncLogInterface[]
     */
    public function findByStatus(string $status): array
    {
        return $this->findBy(['status' => $status], ['startedAt' => 'DESC']);
    }
}
