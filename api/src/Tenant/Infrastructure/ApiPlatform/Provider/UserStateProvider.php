<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\ApiPlatform\Provider;

use ApiPlatform\Metadata\IriConverterInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGenerator;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use ApiPlatform\State\Pagination\Pagination;
use App\Tenant\Domain\Model\User;
use App\Tenant\Domain\Repository\UserRepositoryInterface;
use App\Tenant\Infrastructure\ApiPlatform\Collection\PaginatedDtoCollection;
use App\Tenant\Infrastructure\ApiPlatform\Dto\UserDto;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * State Provider that transforms User entity to UserDTO.
 *
 * Solves the conflict between Symfony Security UserInterface
 * and API Platform resource serialization.
 */
final readonly class UserStateProvider implements ProviderInterface
{
    /**
     * @param iterable<QueryCollectionExtensionInterface> $collectionExtensions
     */
    public function __construct(
        private UserRepositoryInterface $repository,
        private EntityManagerInterface $entityManager,
        private iterable $collectionExtensions,
        private IriConverterInterface $iriConverter
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        // For single item operations (Get, Put, Patch, Delete)
        if (isset($uriVariables['id'])) {
            $user = $this->repository->find($uriVariables['id']);

            if (!$user) {
                return null;
            }

            return $this->transformToDto($user);
        }

        // For collection operations (GetCollection)
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('u')
            ->from(User::class, 'u');

        // Apply custom filters (WITHOUT order) from query parameters
        $this->applyCustomFilters($queryBuilder, $context);

        $queryNameGenerator = new QueryNameGenerator();

        // Apply extensions (filters, pagination, etc.)
        foreach ($this->collectionExtensions as $extension) {
            $extension->applyToCollection(
                $queryBuilder,
                $queryNameGenerator,
                User::class,
                $operation,
                $context
            );
        }

        // Apply custom order AFTER extensions to avoid being overridden
        $this->applyCustomOrder($queryBuilder, $context);

        // Use Doctrine Paginator to preserve total count for API Platform
        $query = $queryBuilder->getQuery();
        $paginator = new Paginator($query);
        $totalCount = count($paginator);

        // Transform paginated entities to DTOs
        $dtos = array_map(
            fn(User $user) => $this->transformToDto($user),
            iterator_to_array($paginator->getIterator())
        );

        // Return a Countable collection so API Platform knows the total count
        return new PaginatedDtoCollection($dtos, $totalCount);
    }

    /**
     * Apply custom filters to QueryBuilder based on query parameters.
     *
     * This is needed because Doctrine ORM filters cannot be applied to DTOs.
     */
    private function applyCustomFilters($queryBuilder, array $context): void
    {
        $filters = $context['filters'] ?? [];

        // Search filter on email (partial match)
        if (isset($filters['email'])) {
            $queryBuilder
                ->andWhere('u.email LIKE :email')
                ->setParameter('email', '%' . $filters['email'] . '%');
        }

        // Search filter on firstName (exact match)
        if (isset($filters['firstName'])) {
            $queryBuilder
                ->andWhere('u.firstName = :firstName')
                ->setParameter('firstName', $filters['firstName']);
        }

        // Search filter on lastName (exact match)
        if (isset($filters['lastName'])) {
            $queryBuilder
                ->andWhere('u.lastName = :lastName')
                ->setParameter('lastName', $filters['lastName']);
        }

        // Filter by company (exact match using IRI)
        if (isset($filters['company'])) {
            // Extract company ID from IRI (e.g., "/admin/companies/1" -> 1)
            $companyIri = $filters['company'];
            if (preg_match('/\/admin\/companies\/(\d+)/', $companyIri, $matches)) {
                $companyId = (int) $matches[1];
                $queryBuilder
                    ->andWhere('u.company = :company')
                    ->setParameter('company', $companyId);
            }
        }
    }

    /**
     * Apply custom order to QueryBuilder.
     *
     * This is applied AFTER collection extensions to prevent being overridden.
     */
    private function applyCustomOrder($queryBuilder, array $context): void
    {
        $filters = $context['filters'] ?? [];

        // Order by (supports multiple fields)
        if (isset($filters['order'])) {
            // Reset any existing order to ensure our custom order takes precedence
            $queryBuilder->resetDQLPart('orderBy');

            foreach ($filters['order'] as $field => $direction) {
                $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

                // Map allowed fields
                $allowedFields = ['lastName', 'firstName', 'email', 'createdAt'];
                if (in_array($field, $allowedFields, true)) {
                    $queryBuilder->addOrderBy('u.' . $field, $direction);
                }
            }
        }
    }

    private function transformToDto(User $user): UserDto
    {
        $dto = new UserDto();
        $dto->id = $user->getId();
        $dto->createdAt = $user->getCreatedAt() instanceof \DateTimeInterface
            ? \DateTimeImmutable::createFromInterface($user->getCreatedAt())
            : null;
        $dto->updatedAt = $user->getUpdatedAt() instanceof \DateTimeInterface
            ? \DateTimeImmutable::createFromInterface($user->getUpdatedAt())
            : null;
        $dto->email = $user->getEmail() ?? '';
        $dto->firstName = $user->getFirstName() ?? '';
        $dto->lastName = $user->getLastName() ?? '';

        // Convert Company object to IRI string
        $company = $user->getCompany();
        $dto->company = $company !== null
            ? $this->iriConverter->getIriFromResource($company)
            : null;

        $dto->roles = $user->getRoles();
        $dto->active = $user->isActive();
        $dto->fullName = $user->getFullName();
        $dto->isSuperAdmin = $user->isSuperAdmin();

        return $dto;
    }
}
