<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\ApiPlatform\Provider;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGenerator;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Tenant\Domain\Repository\UserRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;

/**
 * State Provider for User resources.
 *
 * Handles fetching User entities for API Platform operations.
 */
final readonly class UserProvider implements ProviderInterface
{
    /**
     * @param iterable<QueryCollectionExtensionInterface> $collectionExtensions
     */
    public function __construct(
        private UserRepositoryInterface $repository,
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
            ->select('u')
            ->from('App\Tenant\Domain\Model\User', 'u');

        $queryNameGenerator = new QueryNameGenerator();

        // Apply extensions (filters, pagination, etc.)
        foreach ($this->collectionExtensions as $extension) {
            $extension->applyToCollection(
                $queryBuilder,
                $queryNameGenerator,
                'App\Tenant\Domain\Model\User',
                $operation,
                $context
            );
        }

        return $queryBuilder->getQuery()->getResult();
    }
}
