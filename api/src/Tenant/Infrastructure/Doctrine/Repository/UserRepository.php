<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\Doctrine\Repository;

use App\Tenant\Domain\Model\CompanyInterface;
use App\Tenant\Domain\Model\User;
use App\Tenant\Domain\Model\UserInterface;
use App\Tenant\Domain\Repository\UserRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;

/**
 * Doctrine implementation of UserRepositoryInterface.
 *
 * Extends Sylius EntityRepository for standard CRUD operations.
 */
final class UserRepository extends EntityRepository implements UserRepositoryInterface
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct($entityManager, $entityManager->getClassMetadata(User::class));
    }

    public function findByEmail(string $email): ?UserInterface
    {
        return $this->findOneBy(['email' => $email]);
    }

    /**
     * @return array<UserInterface>
     */
    public function findByCompany(CompanyInterface $company): array
    {
        return $this->findBy(['company' => $company], ['lastName' => 'ASC']);
    }

    /**
     * @return array<UserInterface>
     */
    public function findActiveByCompany(CompanyInterface $company): array
    {
        return $this->createQueryBuilder('u')
            ->where('u.company = :company')
            ->andWhere('u.active = :active')
            ->setParameter('company', $company)
            ->setParameter('active', true)
            ->orderBy('u.lastName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function save(UserInterface $user): void
    {
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }
}
