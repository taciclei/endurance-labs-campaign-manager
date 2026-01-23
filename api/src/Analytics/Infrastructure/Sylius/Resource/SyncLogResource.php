<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\Sylius\Resource;

use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Analytics\Domain\Model\SyncLog;

/**
 * API Platform Resource configuration for SyncLog.
 */
#[ApiResource(
    shortName: 'SyncLog',
    class: SyncLog::class,
    uriTemplate: '/admin/sync-logs',
    operations: [
        new GetCollection(paginationClientItemsPerPage: true),
    ],
    normalizationContext: [
        'groups' => ['SyncLog:read'],
        'skip_null_values' => true,
    ],
    security: 'is_granted("OIDC_SUPER_ADMIN")',
)]
#[ApiResource(
    shortName: 'SyncLog',
    class: SyncLog::class,
    uriTemplate: '/admin/sync-logs/{id}',
    operations: [
        new Get(),
    ],
    normalizationContext: [
        'groups' => ['SyncLog:read', 'SyncLog:read:detail'],
        'skip_null_values' => true,
    ],
    security: 'is_granted("OIDC_SUPER_ADMIN")',
)]
#[ApiFilter(SearchFilter::class, properties: ['status' => 'exact', 'type' => 'exact'])]
#[ApiFilter(OrderFilter::class, properties: ['startedAt', 'completedAt'])]
#[ApiFilter(DateFilter::class, properties: ['startedAt', 'completedAt'])]
#[ApiProperty(identifier: true)]
class SyncLogResource
{
}
