<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\ApiPlatform\Dto;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\CampaignManagement\Application\Query\GetCampaignStats\CampaignStatsResult;
use App\CampaignManagement\Application\Query\GetCampaignStats\ChannelStatsResult;
use App\CampaignManagement\Infrastructure\ApiPlatform\Provider\CampaignStatsProvider;

/**
 * DTO for campaign statistics API endpoint.
 */
#[ApiResource(
    uriTemplate: '/campaigns/{id}/stats',
    operations: [
        new Get(
            uriVariables: ['id'],
            provider: CampaignStatsProvider::class,
            description: 'Récupère les statistiques détaillées d\'une campagne avec filtrage par date (query params: startDate, endDate, includeChannels, includeGeo)',
            security: 'is_granted("OIDC_USER")',
        ),
    ],
)]
class CampaignStatsDto
{
    #[ApiProperty(identifier: true)]
    public int $campaignId;

    #[ApiProperty(
        description: 'Nom de la campagne',
        example: 'Black Friday 2026'
    )]
    public string $campaignName;

    #[ApiProperty(
        description: 'Statut actuel de la campagne',
        example: 'active'
    )]
    public string $status;

    #[ApiProperty(
        description: 'Nombre total de clics (avec filtrage date appliqué)',
        example: 1542
    )]
    public int $totalClicks;

    #[ApiProperty(
        description: 'Nombre total de canaux dans la campagne',
        example: 5
    )]
    public int $totalChannels;

    #[ApiProperty(
        description: 'Date de début de la campagne',
        example: '2026-01-01T00:00:00+00:00'
    )]
    public ?\DateTimeImmutable $startDate;

    #[ApiProperty(
        description: 'Date de fin de la campagne',
        example: '2026-01-31T23:59:59+00:00'
    )]
    public ?\DateTimeImmutable $endDate;

    #[ApiProperty(
        description: 'Détail des statistiques par canal',
        example: [
            [
                'channelId' => 1,
                'channelName' => 'LinkedIn Post',
                'channelType' => 'social_media',
                'bitlink' => 'bit.ly/abc123',
                'totalClicks' => 850,
                'percentageOfTotal' => 55.12,
            ],
        ]
    )]
    public array $channelBreakdown = [];

    #[ApiProperty(
        description: 'Répartition géographique des clics (pays => nombre)',
        example: ['FR' => 892, 'BE' => 423, 'CH' => 227]
    )]
    public array $geographicData = [];

    #[ApiProperty(
        description: 'Date de début du filtrage appliqué',
        example: '2026-01-01T00:00:00+00:00'
    )]
    public ?\DateTimeImmutable $queryStartDate;

    #[ApiProperty(
        description: 'Date de fin du filtrage appliqué',
        example: '2026-01-17T23:59:59+00:00'
    )]
    public ?\DateTimeImmutable $queryEndDate;

    public static function fromQueryResult(CampaignStatsResult $result): self
    {
        $dto = new self();
        $dto->campaignId = $result->campaignId;
        $dto->campaignName = $result->campaignName;
        $dto->status = $result->status;
        $dto->totalClicks = $result->totalClicks;
        $dto->totalChannels = $result->totalChannels;
        $dto->startDate = $result->startDate;
        $dto->endDate = $result->endDate;
        $dto->queryStartDate = $result->queryStartDate;
        $dto->queryEndDate = $result->queryEndDate;
        $dto->geographicData = $result->geographicData;

        // Transform channel breakdown
        $dto->channelBreakdown = array_map(
            fn(ChannelStatsResult $channel) => [
                'channelId' => $channel->channelId,
                'channelName' => $channel->channelName,
                'channelType' => $channel->channelType,
                'bitlink' => $channel->bitlink,
                'totalClicks' => $channel->totalClicks,
                'percentageOfTotal' => round($channel->percentageOfTotal, 2),
            ],
            $result->channelBreakdown
        );

        return $dto;
    }
}
