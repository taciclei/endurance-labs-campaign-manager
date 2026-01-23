<?php

declare(strict_types=1);

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Service d'intégration avec l'API Bitly.
 *
 * @see https://dev.bitly.com/api-reference
 */
readonly class BitlyService
{
    private const string BITLY_API_BASE_URL = 'https://api-ssl.bitly.com/v4';

    public function __construct(
        private HttpClientInterface $httpClient,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Crée un lien court (Bitlink).
     *
     * @param string $longUrl   URL longue à raccourcir
     * @param string $apiKey    Clé API Bitly Master
     * @param string $title     Titre du lien (optionnel)
     * @param array  $tags      Tags pour organiser les liens (optionnel)
     *
     * @return string|null Le Bitlink créé (ex: "bit.ly/3xYzAbc") ou null en cas d'erreur
     */
    public function createShortLink(string $longUrl, string $apiKey, ?string $title = null, array $tags = []): ?string
    {
        try {
            $payload = [
                'long_url' => $longUrl,
                'domain' => 'bit.ly',
            ];

            if ($title) {
                $payload['title'] = $title;
            }

            if (!empty($tags)) {
                $payload['tags'] = $tags;
            }

            $response = $this->httpClient->request('POST', self::BITLY_API_BASE_URL.'/shorten', [
                'headers' => [
                    'Authorization' => 'Bearer '.$apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
            ]);

            $data = $response->toArray();

            // Retourne le Bitlink sans le protocole (ex: "bit.ly/3xYzAbc")
            return $data['id'] ?? null;
        } catch (ExceptionInterface $e) {
            $this->logger?->error('Bitly API error while creating short link', [
                'error' => $e->getMessage(),
                'long_url' => $longUrl,
            ]);

            return null;
        }
    }

    /**
     * Récupère les statistiques de clics pour un Bitlink.
     *
     * @param string $bitlink Bitlink (ex: "bit.ly/3xYzAbc")
     * @param string $apiKey  Clé API Bitly Master
     * @param string $unit    Unité de temps (minute, hour, day, week, month)
     * @param int    $units   Nombre d'unités à récupérer (-1 pour tout l'historique)
     *
     * @return array{total_clicks: int, clicks: array<array{date: string, clicks: int}>}
     */
    public function getClickStats(string $bitlink, string $apiKey, string $unit = 'day', int $units = -1): array
    {
        try {
            $response = $this->httpClient->request('GET', self::BITLY_API_BASE_URL.'/bitlinks/'.$bitlink.'/clicks', [
                'headers' => [
                    'Authorization' => 'Bearer '.$apiKey,
                ],
                'query' => [
                    'unit' => $unit,
                    'units' => $units,
                ],
            ]);

            $data = $response->toArray();

            $clicks = [];
            foreach ($data['link_clicks'] ?? [] as $click) {
                $clicks[] = [
                    'date' => $click['date'],
                    'clicks' => $click['clicks'],
                ];
            }

            return [
                'total_clicks' => $data['total_clicks'] ?? 0,
                'clicks' => $clicks,
            ];
        } catch (ExceptionInterface $e) {
            $this->logger?->error('Bitly API error while fetching click stats', [
                'error' => $e->getMessage(),
                'bitlink' => $bitlink,
            ]);

            return [
                'total_clicks' => 0,
                'clicks' => [],
            ];
        }
    }

    /**
     * Récupère les statistiques de clics par pays.
     *
     * @param string $bitlink Bitlink (ex: "bit.ly/3xYzAbc")
     * @param string $apiKey  Clé API Bitly Master
     * @param string $unit    Unité de temps (day, week, month)
     * @param int    $units   Nombre d'unités à récupérer (-1 pour tout l'historique)
     *
     * @return array<array{country: string, clicks: int}>
     */
    public function getClicksByCountry(string $bitlink, string $apiKey, string $unit = 'day', int $units = -1): array
    {
        try {
            $response = $this->httpClient->request('GET', self::BITLY_API_BASE_URL.'/bitlinks/'.$bitlink.'/countries', [
                'headers' => [
                    'Authorization' => 'Bearer '.$apiKey,
                ],
                'query' => [
                    'unit' => $unit,
                    'units' => $units,
                ],
            ]);

            $data = $response->toArray();

            $clicksByCountry = [];
            foreach ($data['metrics'] ?? [] as $metric) {
                $clicksByCountry[] = [
                    'country' => $metric['value'],
                    'clicks' => $metric['clicks'],
                ];
            }

            return $clicksByCountry;
        } catch (ExceptionInterface $e) {
            $this->logger?->error('Bitly API error while fetching clicks by country', [
                'error' => $e->getMessage(),
                'bitlink' => $bitlink,
            ]);

            return [];
        }
    }

    /**
     * Récupère les informations d'un Bitlink.
     *
     * @param string $bitlink Bitlink (ex: "bit.ly/3xYzAbc")
     * @param string $apiKey  Clé API Bitly Master
     *
     * @return array{id: string, long_url: string, title: string, created_at: string}|null
     */
    public function getBitlinkInfo(string $bitlink, string $apiKey): ?array
    {
        try {
            $response = $this->httpClient->request('GET', self::BITLY_API_BASE_URL.'/bitlinks/'.$bitlink, [
                'headers' => [
                    'Authorization' => 'Bearer '.$apiKey,
                ],
            ]);

            $data = $response->toArray();

            return [
                'id' => $data['id'] ?? '',
                'long_url' => $data['long_url'] ?? '',
                'title' => $data['title'] ?? '',
                'created_at' => $data['created_at'] ?? '',
            ];
        } catch (ExceptionInterface $e) {
            $this->logger?->error('Bitly API error while fetching bitlink info', [
                'error' => $e->getMessage(),
                'bitlink' => $bitlink,
            ]);

            return null;
        }
    }

    /**
     * Récupère les clics détaillés pour une période donnée.
     *
     * NOTE: L'API Bitly ne fournit pas les données pays par jour individuellement.
     * Les données de pays retournées sont agrégées sur toute la période.
     * Pour avoir des données pays par jour, il faudrait faire une requête par jour,
     * ce qui n'est pas optimal pour respecter les quotas API.
     *
     * @param string              $bitlink   Bitlink (ex: "bit.ly/3xYzAbc")
     * @param string              $apiKey    Clé API Bitly Master
     * @param \DateTimeImmutable  $startDate Date de début
     * @param \DateTimeImmutable  $endDate   Date de fin
     *
     * @return array{
     *     clicksByDay: array<array{date: string, clicks: int}>,
     *     clicksByCountry: array<array{country: string, clicks: int}>,
     *     totalClicks: int
     * }
     */
    public function getDetailedClicksForPeriod(string $bitlink, string $apiKey, \DateTimeImmutable $startDate, \DateTimeImmutable $endDate): array
    {
        // Calcul du nombre de jours
        $interval = $startDate->diff($endDate);
        $days = (int) $interval->format('%a');

        if ($days < 0) {
            throw new \InvalidArgumentException('Start date must be before end date');
        }

        // Récupère les stats globales par jour
        $clickStats = $this->getClickStats($bitlink, $apiKey, 'day', $days);

        // Récupère les stats par pays (agrégées sur la période)
        $clicksByCountry = $this->getClicksByCountry($bitlink, $apiKey, 'day', $days);

        // Retourne les données séparément avec une structure plus claire
        return [
            'clicksByDay' => $clickStats['clicks'],
            'clicksByCountry' => $clicksByCountry,
            'totalClicks' => $clickStats['total_clicks'],
        ];
    }
}
