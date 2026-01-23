<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\ApiPlatform\Provider;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGenerator;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Tenant\Domain\Repository\CompanyRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * State Provider for Company resources.
 *
 * Handles fetching Company entities for API Platform operations.
 */
final readonly class CompanyProvider implements ProviderInterface
{
    /**
     * @param iterable<QueryCollectionExtensionInterface> $collectionExtensions
     */
    public function __construct(
        private CompanyRepositoryInterface $repository,
        private EntityManagerInterface $entityManager,
        private iterable $collectionExtensions = []
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        // For single item operations (Get)
        if (isset($uriVariables['id'])) {
            return $this->repository->find($uriVariables['id']);
        }

        // For collection operations (GetCollection)
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from('App\Tenant\Domain\Model\Company', 'c');

        $queryNameGenerator = new QueryNameGenerator();

        // Apply extensions (filters, pagination, etc.)
        foreach ($this->collectionExtensions as $extension) {
            $extension->applyToCollection(
                $queryBuilder,
                $queryNameGenerator,
                'App\Tenant\Domain\Model\Company',
                $operation,
                $context
            );
        }

        // Use Doctrine Paginator to preserve total count for API Platform
        return new Paginator($queryBuilder->getQuery());
    }
}
