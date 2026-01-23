<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\ApiPlatform\Dto;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\Analytics\Infrastructure\ApiPlatform\Provider\ChannelStatsProvider;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * DTO pour les statistiques détaillées d'un canal.
 *
 * Fournit une analyse approfondie des performances d'un canal de diffusion
 * spécifique (bitlink), incluant les métriques temporelles, la répartition
 * géographique et les tendances d'évolution.
 */
#[ApiResource(
    uriTemplate: '/channel-stats/{id}',
    operations: [
        new Get(
            provider: ChannelStatsProvider::class,
            description: 'Récupère les statistiques détaillées d\'un canal de diffusion',
        ),
    ],
    formats: ['json' => ['application/json']],
    normalizationContext: [
        'groups' => ['ChannelStats:read'],
        'skip_null_values' => true,
    ],
    security: 'is_granted("OIDC_USER")',
)]
class ChannelStats
{
    #[ApiProperty(
        identifier: true,
        description: 'ID du canal (identifiant)',
        example: 'channel-stats-42',
    )]
    #[Groups(['ChannelStats:read'])]
    public string $id;

    #[ApiProperty(
        description: 'ID du canal',
        example: 42,
    )]
    #[Groups(['ChannelStats:read'])]
    public ?int $channelId = null;

    #[ApiProperty(
        description: 'Nom du canal de diffusion',
        example: 'LinkedIn Post - Black Friday',
    )]
    #[Groups(['ChannelStats:read'])]
    public ?string $channelName = null;

    #[ApiProperty(
        description: 'Lien court Bitly associé',
        example: 'bit.ly/3xYzAbc',
    )]
    #[Groups(['ChannelStats:read'])]
    public ?string $bitlink = null;

    #[ApiProperty(
        description: 'URL cible du lien court',
        example: 'https://example.com/promo/black-friday',
    )]
    #[Groups(['ChannelStats:read'])]
    public ?string $targetUrl = null;

    #[ApiProperty(
        description: 'ID de la campagne parente',
        example: 12,
    )]
    #[Groups(['ChannelStats:read'])]
    public ?int $campaignId = null;

    #[ApiProperty(
        description: 'Nom de la campagne parente',
        example: 'Black Friday 2024',
    )]
    #[Groups(['ChannelStats:read'])]
    public ?string $campaignName = null;

    #[ApiProperty(
        description: 'Nombre total de clics historiques sur ce canal',
        example: 1247,
    )]
    #[Groups(['ChannelStats:read'])]
    public int $totalClicks = 0;

    #[ApiProperty(
        description: 'Nombre de clics des 7 derniers jours',
        example: 156,
    )]
    #[Groups(['ChannelStats:read'])]
    public int $clicksLast7Days = 0;

    #[ApiProperty(
        description: 'Nombre de clics des 30 derniers jours',
        example: 523,
    )]
    #[Groups(['ChannelStats:read'])]
    public int $clicksLast30Days = 0;

    #[ApiProperty(
        description: 'Moyenne de clics par jour',
        example: 17.43,
    )]
    #[Groups(['ChannelStats:read'])]
    public float $averageClicksPerDay = 0.0;

    #[ApiProperty(
        description: 'Pourcentage de croissance par rapport à la période précédente',
        example: 23.5,
    )]
    #[Groups(['ChannelStats:read'])]
    public float $clicksGrowthPercentage = 0.0;

    /**
     * Évolution quotidienne des clics sur les 30 derniers jours.
     *
     * @var array<array{date: string, clicks: int}>
     */
    #[ApiProperty(
        description: 'Évolution quotidienne des clics (30 derniers jours)',
        example: [
            ['date' => '2024-01-15', 'clicks' => 18],
            ['date' => '2024-01-16', 'clicks' => 22],
        ],
    )]
    #[Groups(['ChannelStats:read'])]
    public array $clicksByDay = [];

    /**
     * Top 10 des pays par nombre de clics.
     *
     * @var array<array{country: string, clicks: int, percentage: float}>
     */
    #[ApiProperty(
        description: 'Top 10 des pays par nombre de clics',
        example: [
            ['country' => 'FR', 'clicks' => 456, 'percentage' => 36.6],
            ['country' => 'BE', 'clicks' => 234, 'percentage' => 18.8],
        ],
    )]
    #[Groups(['ChannelStats:read'])]
    public array $topCountries = [];

    #[ApiProperty(
        description: 'Date du premier clic enregistré',
        example: '2024-01-01T10:30:00+00:00',
    )]
    #[Groups(['ChannelStats:read'])]
    public ?\DateTimeImmutable $firstClickDate = null;

    #[ApiProperty(
        description: 'Date du dernier clic enregistré',
        example: '2024-01-16T14:22:00+00:00',
    )]
    #[Groups(['ChannelStats:read'])]
    public ?\DateTimeImmutable $lastClickDate = null;
}
