<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Event;

/**
 * Domain event fired when a company is created.
 */
final readonly class CompanyCreated
{
    public function __construct(
        public int $companyId,
        public string $name,
        public \DateTimeImmutable $occurredOn = new \DateTimeImmutable()
    ) {
    }
}
