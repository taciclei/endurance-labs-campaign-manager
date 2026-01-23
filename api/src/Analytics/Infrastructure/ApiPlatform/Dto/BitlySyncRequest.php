<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\ApiPlatform\Dto;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\Analytics\Infrastructure\ApiPlatform\Processor\SyncClicksFromBitlyProcessor;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * DTO pour declencher une synchronisation Bitly manuelle.
 *
 * Permet de synchroniser les statistiques de clics depuis l'API Bitly
 * pour une campagne specifique ou pour toutes les campagnes.
 */
#[ApiResource(
    uriTemplate: '/admin/bitly/sync',
    operations: [
        new Post(
            processor: SyncClicksFromBitlyProcessor::class,
            output: \App\Analytics\Infrastructure\ApiPlatform\Dto\BitlySyncResponse::class,
            description: 'Synchronise les statistiques de clics depuis Bitly',
        ),
    ],
    normalizationContext: [
        'groups' => ['BitlySync:read'],
    ],
    denormalizationContext: [
        'groups' => ['BitlySync:write'],
    ],
    security: 'is_granted("OIDC_SUPER_ADMIN")',
)]
class BitlySyncRequest
{
    /**
     * ID de la campagne specifique a synchroniser (null pour toutes).
     */
    #[ApiProperty(
        description: 'ID de la campagne à synchroniser (omettez pour synchroniser toutes les campagnes)',
        example: 42,
    )]
    #[Groups(['BitlySync:write'])]
    #[Assert\Positive]
    public ?int $campaignId = null;

    /**
     * Nombre de jours d'historique a synchroniser (1-120).
     *
     * Note: Bitly conserve l'historique pendant 120 jours maximum.
     * L'application stocke les donnees localement pour un archivage permanent.
     */
    #[ApiProperty(
        description: 'Nombre de jours d\'historique à synchroniser (max 120 jours, limite de l\'API Bitly)',
        example: 30,
    )]
    #[Groups(['BitlySync:write'])]
    #[Assert\Positive]
    #[Assert\LessThanOrEqual(120)]
    public int $days = 30;

    /**
     * Executer la synchronisation de maniere asynchrone.
     *
     * En mode asynchrone, la synchronisation est mise en file d'attente
     * et executee en arriere-plan. En mode synchrone, la reponse
     * contient les resultats detailles de la synchronisation.
     */
    #[ApiProperty(
        description: 'Exécuter la synchronisation en arrière-plan (recommandé pour des synchronisations longues)',
        example: true,
    )]
    #[Groups(['BitlySync:write'])]
    public bool $async = true;
}
