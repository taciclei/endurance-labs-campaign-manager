<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\Doctrine\Repository;

use App\CampaignManagement\Domain\Model\Campaign;
use App\CampaignManagement\Domain\Model\CampaignInterface;
use App\CampaignManagement\Domain\Model\ValueObject\CampaignStatus;
use App\CampaignManagement\Domain\Repository\CampaignRepositoryInterface;
use App\Tenant\Domain\Model\CompanyInterface;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;

/**
 * Doctrine implementation of CampaignRepositoryInterface.
 *
 * Extends Sylius EntityRepository for standard CRUD operations.
 */
final class CampaignRepository extends EntityRepository implements CampaignRepositoryInterface
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct($entityManager, $entityManager->getClassMetadata(Campaign::class));
    }

    /**
     * @return array<CampaignInterface>
     */
    public function findByCompany(CompanyInterface $company): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.company = :company')
            ->setParameter('company', $company)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<CampaignInterface>
     */
    public function findActiveByCompany(CompanyInterface $company): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.company = :company')
            ->andWhere('c.status = :status')
            ->setParameter('company', $company)
            ->setParameter('status', CampaignStatus::active())
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<CampaignInterface>
     */
    public function findByStatus(CampaignStatus $status): array
    {
        return $this->findBy(['status' => $status], ['createdAt' => 'DESC']);
    }
}
