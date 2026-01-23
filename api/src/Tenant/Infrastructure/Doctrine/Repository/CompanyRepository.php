<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\Doctrine\Repository;

use App\Tenant\Domain\Model\Company;
use App\Tenant\Domain\Model\CompanyInterface;
use App\Tenant\Domain\Repository\CompanyRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;

/**
 * Doctrine implementation of CompanyRepositoryInterface.
 *
 * Extends Sylius EntityRepository for standard CRUD operations.
 */
final class CompanyRepository extends EntityRepository implements CompanyRepositoryInterface
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct($entityManager, $entityManager->getClassMetadata(Company::class));
    }

    /**
     * @return array<CompanyInterface>
     */
    public function findActive(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.active = :active')
            ->setParameter('active', true)
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
