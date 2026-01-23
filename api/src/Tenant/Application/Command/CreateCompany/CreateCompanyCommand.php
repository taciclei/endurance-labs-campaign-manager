<?php

declare(strict_types=1);

namespace App\Tenant\Application\Command\CreateCompany;

/**
 * Command for creating a new company.
 */
final readonly class CreateCompanyCommand
{
    public function __construct(
        public string $name,
        public ?string $phone = null,
        public ?string $address = null,
        public ?string $city = null,
        public ?string $postalCode = null,
        public ?string $country = null
    ) {
    }
}
