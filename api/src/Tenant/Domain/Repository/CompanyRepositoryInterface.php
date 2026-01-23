<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Repository;

use App\Tenant\Domain\Model\CompanyInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;

/**
 * Company Repository Interface.
 *
 * Extends Sylius RepositoryInterface for standard CRUD operations.
 */
interface CompanyRepositoryInterface extends RepositoryInterface
{
    /**
     * @return array<CompanyInterface>
     */
    public function findActive(): array;
}
