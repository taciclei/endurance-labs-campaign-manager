<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\ApiPlatform\Dto;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\CampaignManagement\Infrastructure\ApiPlatform\Processor\DuplicateCampaignProcessor;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * DTO for duplicating a campaign.
 */
#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/admin/campaigns/{id}/duplicate',
            uriVariables: ['id'],
            processor: DuplicateCampaignProcessor::class,
            output: \App\CampaignManagement\Domain\Model\Campaign::class,
            status: 201,
            description: 'Duplique une campagne existante avec ses canaux',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            formats: ['jsonld' => ['application/ld+json'], 'json' => ['application/json']],
            normalizationContext: ['groups' => ['Campaign:read:admin']],
            denormalizationContext: ['groups' => ['DuplicateCampaignRequest:write']],
        ),
    ],
)]
class DuplicateCampaignRequest
{
    #[ApiProperty(
        identifier: false,
        description: 'Nom de la nouvelle campagne',
        example: 'Black Friday 2026 (copie)',
    )]
    #[Groups(['DuplicateCampaignRequest:write'])]
    #[Assert\NotBlank(message: 'Le nom de la campagne est requis')]
    #[Assert\Length(min: 2, max: 255)]
    public string $newName;

    #[ApiProperty(
        description: 'Dupliquer les canaux de la campagne source',
        example: true,
    )]
    #[Groups(['DuplicateCampaignRequest:write'])]
    public bool $duplicateChannels = true;

    #[ApiProperty(
        description: 'Conserver les dates de début et fin de la campagne source',
        example: false,
    )]
    #[Groups(['DuplicateCampaignRequest:write'])]
    public bool $keepDates = false;
}
