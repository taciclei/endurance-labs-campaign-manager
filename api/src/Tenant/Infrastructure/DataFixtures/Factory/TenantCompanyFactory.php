<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\DataFixtures\Factory;

use App\Tenant\Domain\Model\Company;
use App\Tenant\Domain\Model\ValueObject\CompanyName;
use Zenstruck\Foundry\Persistence\PersistentProxyObjectFactory;

/**
 * Foundry Factory for Company domain model.
 *
 * @extends PersistentProxyObjectFactory<Company>
 */
final class TenantCompanyFactory extends PersistentProxyObjectFactory
{
    /**
     * @return array<string, mixed>
     */
    protected function defaults(): array
    {
        return [
            'name' => self::faker()->company(),
            'phone' => self::faker()->phoneNumber(),
            'address' => self::faker()->streetAddress(),
            'city' => self::faker()->city(),
            'postalCode' => self::faker()->postcode(),
            'country' => self::faker()->countryCode(),
            'active' => self::faker()->boolean(90), // 90% active
        ];
    }

    protected function initialize(): static
    {
        return $this
            ->afterInstantiate(function(Company $company): void {
                // Ensure name is validated through Value Object
                if ($company->getName()) {
                    $companyName = CompanyName::fromString($company->getName());
                    $company->setName($companyName->toString());
                }
            });
    }

    public static function class(): string
    {
        return Company::class;
    }

    /**
     * Create an active company.
     */
    public function asActive(): self
    {
        return $this->with([
            'active' => true,
        ]);
    }

    /**
     * Create an inactive company.
     */
    public function asInactive(): self
    {
        return $this->with([
            'active' => false,
        ]);
    }

    /**
     * Create a company with minimal information.
     */
    public function minimal(): self
    {
        return $this->with([
            'phone' => null,
            'address' => null,
            'city' => null,
            'postalCode' => null,
            'country' => null,
        ]);
    }
}
