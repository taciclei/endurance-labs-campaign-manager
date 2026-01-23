<?php

declare(strict_types=1);

namespace App\Bitly\Infrastructure\Adapter;

use App\Bitly\Domain\Exception\BitlinkNotFoundException;
use App\Bitly\Domain\Exception\BitlyApiException;
use App\Bitly\Domain\Exception\InvalidUrlException;
use App\Bitly\Domain\Model\ValueObject\BitlyApiKey;
use App\Bitly\Domain\Model\ValueObject\BitlyLink;
use App\Bitly\Domain\Model\ValueObject\ClickStats;
use App\Bitly\Domain\Model\ValueObject\LongUrl;
use App\Bitly\Domain\Port\BitlyGatewayInterface;
use App\Bitly\Infrastructure\Factory\BitlyApiKeyFactory;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * HTTP Adapter for Bitly API (Anticorruption Layer).
 *
 * Implements BitlyGatewayInterface using Symfony HTTP Client.
 * Isolates domain from external API implementation details.
 *
 * @see https://dev.bitly.com/api-reference
 */
final readonly class HttpBitlyGateway implements BitlyGatewayInterface
{
    private const string BITLY_API_BASE_URL = 'https://api-ssl.bitly.com/v4';

    public function __construct(
        private HttpClientInterface $httpClient,
        private BitlyApiKeyFactory $apiKeyFactory,
        private ?LoggerInterface $logger = null,
    ) {
    }

    private function getApiKey(): BitlyApiKey
    {
        return ($this->apiKeyFactory)();
    }

    public function createShortLink(LongUrl $longUrl, array $metadata = []): BitlyLink
    {
        try {
            $payload = [
                'long_url' => $longUrl->toString(),
                'domain' => 'bit.ly',
            ];

            if (isset($metadata['title']) && $metadata['title'] !== '') {
                $payload['title'] = $metadata['title'];
            }

            if (isset($metadata['tags']) && is_array($metadata['tags']) && !empty($metadata['tags'])) {
                $payload['tags'] = $metadata['tags'];
            }

            $response = $this->httpClient->request('POST', self::BITLY_API_BASE_URL . '/shorten', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->getApiKey()->toString(),
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
            ]);

            $statusCode = $response->getStatusCode();

            if ($statusCode === 401 || $statusCode === 403) {
                throw BitlyApiException::authenticationFailed();
            }

            if ($statusCode === 429) {
                $retryAfter = (int) ($response->getHeaders()['retry-after'][0] ?? 0);
                throw BitlyApiException::rateLimitExceeded($retryAfter);
            }

            if ($statusCode >= 400) {
                throw BitlyApiException::fromHttpError($statusCode, 'Failed to create short link');
            }

            $data = $response->toArray();

            if (!isset($data['id']) || $data['id'] === '') {
                throw BitlyApiException::fromInvalidResponse('Missing "id" field in response');
            }

            return BitlyLink::fromString($data['id']);
        } catch (ClientExceptionInterface $e) {
            $this->logger?->error('Bitly API client error while creating short link', [
                'error' => $e->getMessage(),
                'long_url' => $longUrl->toString(),
            ]);

            throw BitlyApiException::fromHttpError($e->getCode(), $e->getMessage());
        } catch (TransportExceptionInterface $e) {
            $this->logger?->error('Bitly API transport error while creating short link', [
                'error' => $e->getMessage(),
                'long_url' => $longUrl->toString(),
            ]);

            throw BitlyApiException::fromNetworkError($e->getMessage());
        } catch (ServerExceptionInterface | RedirectionExceptionInterface $e) {
            throw BitlyApiException::fromHttpError($e->getCode(), $e->getMessage());
        }
    }

    public function getClickStats(
        BitlyLink $bitlink,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate,
        string $unit = 'day'
    ): ClickStats {
        try {
            // Calculate number of units (days) from date range
            $units = $startDate->diff($endDate)->days + 1; // +1 to include end date

            $response = $this->httpClient->request(
                'GET',
                self::BITLY_API_BASE_URL . '/bitlinks/' . $bitlink->toShortForm() . '/clicks',
                [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $this->getApiKey()->toString(),
                    ],
                    'query' => [
                        'unit' => $unit,
                        'units' => $units,
                    ],
                ]
            );

            $statusCode = $response->getStatusCode();

            if ($statusCode === 401 || $statusCode === 403) {
                throw BitlyApiException::authenticationFailed();
            }

            if ($statusCode === 404) {
                throw BitlinkNotFoundException::forBitlink($bitlink->toString());
            }

            if ($statusCode === 429) {
                $retryAfter = (int) ($response->getHeaders()['retry-after'][0] ?? 0);
                throw BitlyApiException::rateLimitExceeded($retryAfter);
            }

            if ($statusCode >= 400) {
                throw BitlyApiException::fromHttpError($statusCode, 'Failed to fetch click stats');
            }

            $data = $response->toArray();

            // Bitly API returns 'link_clicks' array with 'date' and 'clicks' fields
            $clicks = [];
            foreach ($data['link_clicks'] ?? [] as $click) {
                $clicks[] = [
                    'date' => $click['date'] ?? '',
                    'count' => (int) ($click['clicks'] ?? 0),
                    'country' => null, // Basic endpoint doesn't include country
                ];
            }

            return ClickStats::fromApiResponse([
                'total_clicks' => $data['total_clicks'] ?? 0,
                'clicks' => $clicks,
            ]);
        } catch (ClientExceptionInterface $e) {
            $this->logger?->error('Bitly API client error while fetching click stats', [
                'error' => $e->getMessage(),
                'bitlink' => $bitlink->toString(),
            ]);

            throw BitlyApiException::fromHttpError($e->getCode(), $e->getMessage());
        } catch (TransportExceptionInterface $e) {
            $this->logger?->error('Bitly API transport error while fetching click stats', [
                'error' => $e->getMessage(),
                'bitlink' => $bitlink->toString(),
            ]);

            throw BitlyApiException::fromNetworkError($e->getMessage());
        } catch (ServerExceptionInterface | RedirectionExceptionInterface $e) {
            throw BitlyApiException::fromHttpError($e->getCode(), $e->getMessage());
        }
    }

    public function verifyBitlink(BitlyLink $bitlink): bool
    {
        try {
            $response = $this->httpClient->request(
                'GET',
                self::BITLY_API_BASE_URL . '/bitlinks/' . $bitlink->toShortForm(),
                [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $this->getApiKey()->toString(),
                    ],
                ]
            );

            return $response->getStatusCode() === 200;
        } catch (ClientExceptionInterface | TransportExceptionInterface | ServerExceptionInterface | RedirectionExceptionInterface $e) {
            $this->logger?->warning('Bitlink verification failed', [
                'bitlink' => $bitlink->toString(),
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Get clicks by country for a Bitlink (helper method not in interface).
     *
     * @internal Used for combining with date-based stats
     *
     * @return array<string, int> Country code => click count
     */
    public function getClicksByCountry(
        BitlyLink $bitlink,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate,
        string $unit = 'day'
    ): array {
        try {
            $units = $startDate->diff($endDate)->days + 1;

            $response = $this->httpClient->request(
                'GET',
                self::BITLY_API_BASE_URL . '/bitlinks/' . $bitlink->toShortForm() . '/countries',
                [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $this->getApiKey()->toString(),
                    ],
                    'query' => [
                        'unit' => $unit,
                        'units' => $units,
                    ],
                ]
            );

            $data = $response->toArray();

            $clicksByCountry = [];
            foreach ($data['metrics'] ?? [] as $metric) {
                $country = $metric['value'] ?? null;
                $clicks = (int) ($metric['clicks'] ?? 0);

                if ($country !== null && $country !== '') {
                    $clicksByCountry[$country] = $clicks;
                }
            }

            return $clicksByCountry;
        } catch (ClientExceptionInterface | TransportExceptionInterface | ServerExceptionInterface | RedirectionExceptionInterface $e) {
            $this->logger?->warning('Failed to fetch clicks by country', [
                'bitlink' => $bitlink->toString(),
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }
}
