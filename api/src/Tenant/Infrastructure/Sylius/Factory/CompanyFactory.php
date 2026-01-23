<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\Sylius\Factory;

use App\Tenant\Domain\Model\Company;
use App\Tenant\Domain\Model\CompanyInterface;
use App\Tenant\Domain\Model\ValueObject\CompanyName;
use Sylius\Component\Resource\Factory\FactoryInterface;

/**
 * Company Factory implementing Sylius FactoryInterface.
 *
 * Provides factory methods for creating Company instances.
 */
final class CompanyFactory implements FactoryInterface
{
    public function createNew(): CompanyInterface
    {
        return new Company();
    }

    /**
     * Create a new company with full details.
     */
    public function createWithDetails(
        CompanyName $name,
        ?string $phone = null,
        ?string $address = null,
        ?string $city = null,
        ?string $postalCode = null,
        ?string $country = null
    ): CompanyInterface {
        return Company::create($name, $phone, $address, $city, $postalCode, $country);
    }
}
