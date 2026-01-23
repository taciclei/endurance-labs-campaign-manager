<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\ApiPlatform\Dto;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * DTO pour la reponse de synchronisation Bitly.
 *
 * Contient les informations sur le statut de la synchronisation
 * et optionnellement les resultats detailles si executee en mode synchrone.
 */
class BitlySyncResponse
{
    /**
     * Statut de la synchronisation.
     */
    #[ApiProperty(
        description: 'Statut de la synchronisation',
        example: 'completed',
        openapiContext: [
            'enum' => ['queued', 'completed', 'failed'],
        ],
    )]
    #[Groups(['BitlySync:read'])]
    public string $status;

    /**
     * Message descriptif du resultat.
     */
    #[ApiProperty(
        description: 'Message décrivant le résultat de la synchronisation',
        example: 'Synchronization completed. 5 channels synced, 0 errors. 42 clicks inserted, 12 updated.',
    )]
    #[Groups(['BitlySync:read'])]
    public string $message;

    /**
     * ID de la campagne synchronisee (null si toutes).
     */
    #[ApiProperty(
        description: 'ID de la campagne synchronisée (null si synchronisation globale)',
        example: 42,
    )]
    #[Groups(['BitlySync:read'])]
    public ?int $campaignId = null;

    /**
     * Nombre de jours synchronises.
     */
    #[ApiProperty(
        description: 'Nombre de jours d\'historique synchronisés',
        example: 30,
    )]
    #[Groups(['BitlySync:read'])]
    public int $days;

    /**
     * Indique si executee en mode asynchrone.
     */
    #[ApiProperty(
        description: 'Indique si la synchronisation a été exécutée en mode asynchrone',
        example: true,
    )]
    #[Groups(['BitlySync:read'])]
    public bool $async;

    /**
     * Date/heure de demarrage de la synchronisation.
     */
    #[ApiProperty(
        description: 'Date et heure de démarrage de la synchronisation',
        example: '2024-01-15T10:30:00+00:00',
    )]
    #[Groups(['BitlySync:read'])]
    public ?\DateTimeImmutable $dispatchedAt = null;

    /**
     * Resultats de la synchronisation synchrone (si async=false).
     *
     * Contient les details de la synchronisation :
     * - synced: nombre de canaux synchronises avec succes
     * - errors: nombre de canaux en erreur
     * - clicksInserted: nombre de nouveaux clics inseres
     * - clicksUpdated: nombre de clics mis a jour
     * - channels: tableau detaille par canal avec status, bitlink, etc.
     */
    #[ApiProperty(
        description: 'Résultats détaillés de la synchronisation (uniquement en mode synchrone)',
        example: [
            'synced' => 5,
            'errors' => 0,
            'clicksInserted' => 42,
            'clicksUpdated' => 12,
            'channels' => [
                [
                    'channelId' => 1,
                    'channelName' => 'LinkedIn Campaign',
                    'bitlink' => 'bit.ly/3xYzAbc',
                    'status' => 'success',
                    'clicksBefore' => 100,
                    'clicksAfter' => 154,
                    'clicksInserted' => 42,
                    'clicksUpdated' => 12,
                ],
            ],
        ],
    )]
    #[Groups(['BitlySync:read'])]
    public ?array $results = null;
}
