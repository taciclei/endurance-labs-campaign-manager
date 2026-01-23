<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\ApiPlatform\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Tenant\Domain\Repository\UserRepositoryInterface;

/**
 * API Platform Processor for updating users.
 *
 * Uses Sylius Repository for simple updates.
 */
final readonly class UpdateUserProcessor implements ProcessorInterface
{
    public function __construct(
        private UserRepositoryInterface $repository
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        // For simple updates, Sylius Repository handles it
        // The data object is already the updated entity

        // Persist changes
        $this->repository->add($data);

        return $data;
    }
}
