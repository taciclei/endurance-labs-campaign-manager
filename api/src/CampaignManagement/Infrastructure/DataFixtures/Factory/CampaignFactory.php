<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\DataFixtures\Factory;

use App\CampaignManagement\Domain\Model\Campaign;
use App\CampaignManagement\Domain\Model\ValueObject\CampaignStatus;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantCompanyFactory;
use Zenstruck\Foundry\Persistence\PersistentProxyObjectFactory;

/**
 * @extends PersistentProxyObjectFactory<Campaign>
 */
final class CampaignFactory extends PersistentProxyObjectFactory
{
    /**
     * @return array<string, mixed>
     */
    protected function defaults(): array
    {
        $startDate = self::faker()->dateTimeBetween('-3 months', 'now');
        $endDate = self::faker()->optional(0.7)->dateTimeBetween($startDate, '+6 months');

        return [
            'name' => self::faker()->catchPhrase(),
            'description' => self::faker()->optional(0.8)->paragraph(),
            'status' => CampaignStatus::draft(), // Default to draft status for workflow consistency
            'startDate' => \DateTimeImmutable::createFromMutable($startDate),
            'endDate' => $endDate ? \DateTimeImmutable::createFromMutable($endDate) : null,
            'company' => TenantCompanyFactory::random(),
        ];
    }

    public static function class(): string
    {
        return Campaign::class;
    }

    /**
     * Crée une campagne active.
     */
    public function active(): self
    {
        return $this->with([
            'status' => CampaignStatus::active(),
        ]);
    }

    /**
     * Crée une campagne en pause.
     */
    public function paused(): self
    {
        return $this->with([
            'status' => CampaignStatus::paused(),
        ]);
    }

    /**
     * Crée une campagne terminée.
     */
    public function completed(): self
    {
        return $this->with([
            'status' => CampaignStatus::completed(),
        ]);
    }

    /**
     * Crée une campagne en brouillon (état initial).
     */
    public function draft(): self
    {
        return $this->with([
            'status' => CampaignStatus::draft(),
        ]);
    }

    /**
     * Crée une campagne archivée.
     */
    public function archived(): self
    {
        return $this->with([
            'status' => CampaignStatus::archived(),
        ]);
    }
}
