<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\ApiPlatform\Dto;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\CampaignManagement\Infrastructure\ApiPlatform\Processor\ApplyCampaignTransitionProcessor;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * DTO for applying a workflow transition to a campaign.
 */
#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/campaigns/{id}/apply-transition',
            uriVariables: ['id'],
            processor: ApplyCampaignTransitionProcessor::class,
            output: \App\CampaignManagement\Domain\Model\Campaign::class,
            status: 201,
            description: 'Applique une transition workflow à une campagne (publish, pause, resume, complete, archive, reactivate)',
            security: 'is_granted("OIDC_USER")',
            formats: ['jsonld' => ['application/ld+json'], 'json' => ['application/json']],
            normalizationContext: ['groups' => ['Campaign:read']],
            denormalizationContext: ['groups' => ['ApplyTransitionRequest:write']],
        ),
    ],
)]
class ApplyTransitionRequest
{
    #[ApiProperty(
        description: 'Nom de la transition à appliquer (publish, pause, resume, complete, archive, reactivate)',
        example: 'publish',
    )]
    #[Groups(['ApplyTransitionRequest:write'])]
    #[Assert\NotBlank(message: 'La transition est requise')]
    #[Assert\Choice(
        choices: ['publish', 'pause', 'resume', 'complete', 'archive', 'reactivate'],
        message: 'Transition invalide. Valeurs possibles : {{ choices }}'
    )]
    public string $transition;
}
