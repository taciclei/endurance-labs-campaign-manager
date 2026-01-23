<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\ApiPlatform\Dto;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\Analytics\Infrastructure\ApiPlatform\Provider\CampaignStatsProvider;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * DTO pour les statistiques agrégées d'une campagne.
 *
 * Fournit une vue complète des performances d'une campagne marketing,
 * incluant les métriques globales, l'évolution temporelle et la répartition
 * géographique des clics.
 */
#[ApiResource(
    uriTemplate: '/campaign-stats/{id}',
    operations: [
        new Get(
            provider: CampaignStatsProvider::class,
            description: 'Récupère les statistiques agrégées d\'une campagne',
        ),
    ],
    formats: ['json' => ['application/json']],
    normalizationContext: [
        'groups' => ['CampaignStats:read'],
        'skip_null_values' => true,
    ],
    security: 'is_granted("OIDC_USER")',
)]
class CampaignStats
{
    #[ApiProperty(
        identifier: true,
        description: 'ID de la campagne (identifiant)',
        example: 'campaign-stats-42',
    )]
    #[Groups(['CampaignStats:read'])]
    public string $id;

    #[ApiProperty(
        description: 'ID de la campagne',
        example: 42,
    )]
    #[Groups(['CampaignStats:read'])]
    public ?int $campaignId = null;

    #[ApiProperty(
        description: 'Nom de la campagne',
        example: 'Black Friday 2024',
    )]
    #[Groups(['CampaignStats:read'])]
    public ?string $campaignName = null;

    #[ApiProperty(
        description: 'Nombre total de canaux (bitlinks) dans la campagne',
        example: 5,
    )]
    #[Groups(['CampaignStats:read'])]
    public int $totalChannels = 0;

    #[ApiProperty(
        description: 'Nombre total de clics sur tous les canaux de la campagne',
        example: 1547,
    )]
    #[Groups(['CampaignStats:read'])]
    public int $totalClicks = 0;

    #[ApiProperty(
        description: 'Moyenne de clics par canal',
        example: 309.4,
    )]
    #[Groups(['CampaignStats:read'])]
    public float $averageClicksPerChannel = 0.0;

    #[ApiProperty(
        description: 'Nombre de clics des 7 derniers jours',
        example: 234,
    )]
    #[Groups(['CampaignStats:read'])]
    public int $clicksLast7Days = 0;

    #[ApiProperty(
        description: 'Nombre de clics des 30 derniers jours',
        example: 892,
    )]
    #[Groups(['CampaignStats:read'])]
    public int $clicksLast30Days = 0;

    /**
     * Évolution quotidienne des clics sur les 30 derniers jours.
     *
     * @var array<array{date: string, clicks: int}>
     */
    #[ApiProperty(
        description: 'Évolution quotidienne des clics (30 derniers jours)',
        example: [
            ['date' => '2024-01-15', 'clicks' => 42],
            ['date' => '2024-01-16', 'clicks' => 38],
        ],
    )]
    #[Groups(['CampaignStats:read'])]
    public array $clicksByDay = [];

    /**
     * Top 10 des pays par nombre de clics.
     *
     * @var array<array{country: string, clicks: int, percentage: float}>
     */
    #[ApiProperty(
        description: 'Top 10 des pays par nombre de clics',
        example: [
            ['country' => 'FR', 'clicks' => 523, 'percentage' => 33.8],
            ['country' => 'US', 'clicks' => 412, 'percentage' => 26.6],
        ],
    )]
    #[Groups(['CampaignStats:read'])]
    public array $topCountries = [];

    /**
     * Top 5 des canaux par nombre de clics.
     *
     * @var array<array{channelId: int, channelName: string, clicks: int, percentage: float}>
     */
    #[ApiProperty(
        description: 'Top 5 des canaux par nombre de clics',
        example: [
            ['channelId' => 12, 'channelName' => 'LinkedIn Post', 'clicks' => 456, 'percentage' => 29.5],
            ['channelId' => 13, 'channelName' => 'Email Campaign', 'clicks' => 389, 'percentage' => 25.2],
        ],
    )]
    #[Groups(['CampaignStats:read'])]
    public array $topChannels = [];
}
