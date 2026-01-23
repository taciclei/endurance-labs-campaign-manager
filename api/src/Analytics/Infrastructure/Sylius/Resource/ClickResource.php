<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\Sylius\Resource;

use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Analytics\Domain\Model\Click;

/**
 * API Platform Resource for Click.
 *
 * Read-only resource (clicks are synchronized from Bitly API).
 *
 * Admin Interface: Full read access with detailed filtering
 * Public Interface: Read-only access for authenticated users
 */
#[ApiResource(
    shortName: 'Click',
    class: Click::class,
    operations: [
        new GetCollection(
            uriTemplate: '/admin/clicks{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            paginationClientItemsPerPage: true,
        ),
        new Get(
            uriTemplate: '/admin/clicks/{id}{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
    ],
    normalizationContext: [
        'groups' => ['Click:read:admin'],
        'skip_null_values' => true,
    ],
    mercure: true,
)]
#[ApiResource(
    shortName: 'Click',
    class: Click::class,
    operations: [
        new GetCollection(
            uriTemplate: '/clicks{._format}',
            security: 'is_granted("OIDC_USER")',
            paginationClientItemsPerPage: true,
        ),
        new Get(
            uriTemplate: '/clicks/{id}{._format}',
            security: 'is_granted("OIDC_USER")',
        ),
    ],
    normalizationContext: [
        'groups' => ['Click:read'],
        'skip_null_values' => true,
    ],
)]
#[ApiFilter(SearchFilter::class, properties: [
    'channel' => 'exact',
    'country' => 'exact',
])]
#[ApiFilter(OrderFilter::class, properties: ['clickedAt', 'count'])]
#[ApiFilter(DateFilter::class, properties: ['clickedAt'])]
final class ClickResource
{
    // This is a configuration class only
    // The actual entity is App\Analytics\Domain\Model\Click
}
