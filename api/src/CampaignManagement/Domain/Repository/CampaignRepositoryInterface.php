<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Repository;

use App\CampaignManagement\Domain\Model\CampaignInterface;
use App\CampaignManagement\Domain\Model\ValueObject\CampaignStatus;
use App\Tenant\Domain\Model\CompanyInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;

/**
 * Campaign Repository Interface.
 *
 * Custom methods for Campaign repository (extends Sylius RepositoryInterface).
 */
interface CampaignRepositoryInterface extends RepositoryInterface
{
    /**
     * @return array<CampaignInterface>
     */
    public function findByCompany(CompanyInterface $company): array;

    /**
     * @return array<CampaignInterface>
     */
    public function findActiveByCompany(CompanyInterface $company): array;

    /**
     * @return array<CampaignInterface>
     */
    public function findByStatus(CampaignStatus $status): array;
}
