<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\ApiPlatform\Dto;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\Analytics\Infrastructure\ApiPlatform\Provider\DashboardStatsProvider;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * DTO pour les statistiques globales du dashboard.
 *
 * Vue d'ensemble consolidée de toutes les métriques de l'application,
 * permettant un suivi rapide des KPIs principaux et des tendances globales.
 * Pour les utilisateurs normaux: statistiques de leur entreprise uniquement.
 * Pour les super-admins: statistiques globales de toutes les entreprises.
 */
#[ApiResource(
    uriTemplate: '/dashboard/stats',
    operations: [
        new Get(
            provider: DashboardStatsProvider::class,
            description: 'Récupère les statistiques globales du dashboard',
        ),
    ],
    formats: ['json' => ['application/json']],
    normalizationContext: [
        'groups' => ['DashboardStats:read'],
        'skip_null_values' => true,
    ],
    security: 'is_granted("OIDC_USER")',
)]
class DashboardStats
{
    #[ApiProperty(
        identifier: true,
        description: 'Identifiant unique pour le dashboard',
        example: 'dashboard',
    )]
    #[Groups(['DashboardStats:read'])]
    public string $id = 'dashboard';

    #[ApiProperty(
        description: 'Nombre total de campagnes',
        example: 24,
    )]
    #[Groups(['DashboardStats:read'])]
    public int $totalCampaigns = 0;

    #[ApiProperty(
        description: 'Nombre de campagnes actives',
        example: 12,
    )]
    #[Groups(['DashboardStats:read'])]
    public int $activeCampaigns = 0;

    #[ApiProperty(
        description: 'Nombre total de canaux (bitlinks)',
        example: 87,
    )]
    #[Groups(['DashboardStats:read'])]
    public int $totalChannels = 0;

    #[ApiProperty(
        description: 'Nombre total de clics historiques',
        example: 15847,
    )]
    #[Groups(['DashboardStats:read'])]
    public int $totalClicks = 0;

    #[ApiProperty(
        description: 'Nombre total d\'entreprises (super-admin uniquement)',
        example: 5,
    )]
    #[Groups(['DashboardStats:read'])]
    public int $totalCompanies = 0;

    #[ApiProperty(
        description: 'Nombre de clics des 7 derniers jours',
        example: 1234,
    )]
    #[Groups(['DashboardStats:read'])]
    public int $clicksLast7Days = 0;

    #[ApiProperty(
        description: 'Nombre de clics des 30 derniers jours',
        example: 4567,
    )]
    #[Groups(['DashboardStats:read'])]
    public int $clicksLast30Days = 0;

    #[ApiProperty(
        description: 'Pourcentage de croissance par rapport aux 30 jours précédents',
        example: 15.3,
    )]
    #[Groups(['DashboardStats:read'])]
    public float $clicksGrowthPercentage = 0.0;

    /**
     * Évolution quotidienne des clics sur les 30 derniers jours.
     *
     * @var array<array{date: string, clicks: int}>
     */
    #[ApiProperty(
        description: 'Évolution quotidienne des clics (30 derniers jours)',
        example: [
            ['date' => '2024-01-15', 'clicks' => 152],
            ['date' => '2024-01-16', 'clicks' => 178],
        ],
    )]
    #[Groups(['DashboardStats:read'])]
    public array $clicksByDay = [];

    /**
     * Top 10 des pays par nombre de clics.
     *
     * @var array<array{country: string, clicks: int}>
     */
    #[ApiProperty(
        description: 'Top 10 des pays par nombre de clics',
        example: [
            ['country' => 'FR', 'clicks' => 5234],
            ['country' => 'US', 'clicks' => 3456],
        ],
    )]
    #[Groups(['DashboardStats:read'])]
    public array $topCountries = [];

    /**
     * Top 5 des campagnes par nombre de clics.
     *
     * @var array<array{campaignId: int, campaignName: string, clicks: int, status: string}>
     */
    #[ApiProperty(
        description: 'Top 5 des campagnes par nombre de clics',
        example: [
            ['campaignId' => 12, 'campaignName' => 'Black Friday 2024', 'clicks' => 2345, 'status' => 'active'],
            ['campaignId' => 8, 'campaignName' => 'Summer Sale', 'clicks' => 1876, 'status' => 'completed'],
        ],
    )]
    #[Groups(['DashboardStats:read'])]
    public array $topCampaigns = [];

    /**
     * Top 10 des canaux par nombre de clics.
     *
     * @var array<array{channelId: int, channelName: string, campaignName: string, clicks: int}>
     */
    #[ApiProperty(
        description: 'Top 10 des canaux par nombre de clics',
        example: [
            ['channelId' => 42, 'channelName' => 'LinkedIn Post', 'campaignName' => 'Black Friday 2024', 'clicks' => 876],
            ['channelId' => 35, 'channelName' => 'Email Newsletter', 'campaignName' => 'Summer Sale', 'clicks' => 654],
        ],
    )]
    #[Groups(['DashboardStats:read'])]
    public array $topChannels = [];
}
