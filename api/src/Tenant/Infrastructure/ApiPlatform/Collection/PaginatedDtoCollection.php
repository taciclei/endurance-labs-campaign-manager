<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\ApiPlatform\Collection;

/**
 * Paginated DTO Collection that preserves total count for API Platform.
 *
 * This is needed when transforming entities to DTOs in a custom State Provider.
 * API Platform needs to know the total count for pagination metadata (hydra:totalItems).
 */
final class PaginatedDtoCollection implements \IteratorAggregate, \Countable
{
    /**
     * @param array<mixed> $items The paginated items (DTOs)
     * @param int $totalCount The total count of all items (before pagination)
     */
    public function __construct(
        private array $items,
        private int $totalCount
    ) {
    }

    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->items);
    }

    public function count(): int
    {
        return $this->totalCount;
    }
}
