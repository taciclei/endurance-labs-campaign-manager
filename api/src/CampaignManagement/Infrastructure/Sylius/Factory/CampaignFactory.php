<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\Sylius\Factory;

use App\CampaignManagement\Domain\Model\Campaign;
use App\CampaignManagement\Domain\Model\CampaignInterface;
use App\Tenant\Domain\Model\CompanyInterface;
use Sylius\Component\Resource\Factory\FactoryInterface;

/**
 * Campaign Factory implementing Sylius FactoryInterface.
 *
 * Provides factory methods for creating Campaign instances.
 */
final class CampaignFactory implements FactoryInterface
{
    public function createNew(): CampaignInterface
    {
        return new Campaign();
    }

    /**
     * Create a new campaign with full details.
     */
    public function createWithDetails(
        string $name,
        CompanyInterface $company,
        string $status = 'draft',
        ?string $description = null,
        ?\DateTimeImmutable $startDate = null,
        ?\DateTimeImmutable $endDate = null
    ): CampaignInterface {
        $campaign = new Campaign();
        $campaign->setName($name);
        $campaign->setCompany($company);
        $campaign->setStatus($status);

        if ($description !== null) {
            $campaign->setDescription($description);
        }

        if ($startDate !== null) {
            $campaign->setStartDate($startDate);
        }

        if ($endDate !== null) {
            $campaign->setEndDate($endDate);
        }

        return $campaign;
    }

    /**
     * Create an active campaign.
     */
    public function createActive(
        string $name,
        CompanyInterface $company,
        ?string $description = null
    ): CampaignInterface {
        return $this->createWithDetails(
            $name,
            $company,
            'active',
            $description,
            new \DateTimeImmutable()
        );
    }

    /**
     * Create a draft campaign (initial workflow state).
     */
    public function createDraft(
        string $name,
        CompanyInterface $company,
        ?string $description = null
    ): CampaignInterface {
        return $this->createWithDetails(
            $name,
            $company,
            'draft',
            $description
        );
    }

    /**
     * Create a paused campaign.
     */
    public function createPaused(
        string $name,
        CompanyInterface $company,
        ?string $description = null
    ): CampaignInterface {
        return $this->createWithDetails(
            $name,
            $company,
            'paused',
            $description,
            new \DateTimeImmutable('-7 days')
        );
    }

    /**
     * Create a completed campaign.
     */
    public function createCompleted(
        string $name,
        CompanyInterface $company,
        ?string $description = null,
        ?\DateTimeImmutable $endDate = null
    ): CampaignInterface {
        return $this->createWithDetails(
            $name,
            $company,
            'completed',
            $description,
            new \DateTimeImmutable('-30 days'),
            $endDate ?? new \DateTimeImmutable('-1 day')
        );
    }

    /**
     * Create an archived campaign.
     */
    public function createArchived(
        string $name,
        CompanyInterface $company,
        ?string $description = null
    ): CampaignInterface {
        return $this->createWithDetails(
            $name,
            $company,
            'archived',
            $description,
            new \DateTimeImmutable('-90 days'),
            new \DateTimeImmutable('-60 days')
        );
    }

    /**
     * Create a campaign with specific date range.
     */
    public function createWithDateRange(
        string $name,
        CompanyInterface $company,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate,
        string $status = 'draft',
        ?string $description = null
    ): CampaignInterface {
        return $this->createWithDetails(
            $name,
            $company,
            $status,
            $description,
            $startDate,
            $endDate
        );
    }

    /**
     * Create an ongoing campaign (started, not yet completed).
     */
    public function createOngoing(
        string $name,
        CompanyInterface $company,
        ?string $description = null,
        int $daysRunning = 7
    ): CampaignInterface {
        return $this->createWithDetails(
            $name,
            $company,
            'active',
            $description,
            new \DateTimeImmutable("-{$daysRunning} days"),
            new \DateTimeImmutable('+30 days')
        );
    }
}
