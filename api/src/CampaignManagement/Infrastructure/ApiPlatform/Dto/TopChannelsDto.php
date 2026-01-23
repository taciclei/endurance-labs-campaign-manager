<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\ApiPlatform\Dto;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use App\CampaignManagement\Application\Query\GetTopPerformingChannels\TopChannelResult;
use App\CampaignManagement\Infrastructure\ApiPlatform\Provider\TopPerformingChannelsProvider;
use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * DTO for top performing channels API endpoint.
 */
#[ApiResource(
    uriTemplate: '/channels/top-performing',
    operations: [
        new GetCollection(
            provider: TopPerformingChannelsProvider::class,
            description: 'Récupère le classement des canaux les plus performants par nombre de clics (query params: companyId, campaignId, limit, startDate, endDate, channelType)',
            security: 'is_granted("OIDC_USER")',
        ),
    ],
    paginationEnabled: false,
)]
class TopChannelsDto
{
    #[ApiProperty(identifier: true)]
    public int $channelId;

    #[ApiProperty(
        description: 'Nom du canal',
        example: 'LinkedIn Post - Black Friday'
    )]
    public string $channelName;

    #[ApiProperty(
        description: 'Type de canal',
        example: 'social_media'
    )]
    public string $typeValue;

    #[ApiProperty(
        description: 'Lien Bitly associé',
        example: 'bit.ly/abc123'
    )]
    public string $bitlink;

    #[ApiProperty(
        description: 'ID de la campagne parente',
        example: 123
    )]
    public int $campaignId;

    #[ApiProperty(
        description: 'Nom de la campagne parente',
        example: 'Black Friday 2026'
    )]
    public string $campaignName;

    #[ApiProperty(
        description: 'Nom de l\'entreprise',
        example: 'Acme Corp'
    )]
    public string $companyName;

    #[ApiProperty(
        description: 'Nombre total de clics',
        example: 1542
    )]
    public int $totalClicks;

    #[ApiProperty(
        description: 'Position dans le classement (1 = meilleur)',
        example: 1
    )]
    public int $ranking;

    public static function fromQueryResult(TopChannelResult $result): self
    {
        $dto = new self();
        $dto->channelId = $result->channelId;
        $dto->channelName = $result->channelName;
        $dto->typeValue = $result->channelType;
        $dto->bitlink = $result->bitlink;
        $dto->campaignId = $result->campaignId;
        $dto->campaignName = $result->campaignName;
        $dto->companyName = $result->companyName;
        $dto->totalClicks = $result->totalClicks;
        $dto->ranking = $result->ranking;

        return $dto;
    }
}
