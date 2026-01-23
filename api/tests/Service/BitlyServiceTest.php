<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\BitlyService;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class BitlyServiceTest extends TestCase
{
    private const API_KEY = 'test_api_key_123';

    public function testCreateShortLinkSuccess(): void
    {
        $mockResponse = new MockResponse(json_encode([
            'id' => 'bit.ly/3xYzAbc',
            'long_url' => 'https://example.com/very-long-url',
            'link' => 'https://bit.ly/3xYzAbc',
        ]));

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BitlyService($httpClient, new NullLogger());

        $bitlink = $service->createShortLink(
            'https://example.com/very-long-url',
            self::API_KEY,
            'Test Link'
        );

        $this->assertSame('bit.ly/3xYzAbc', $bitlink);
    }

    public function testCreateShortLinkWithTags(): void
    {
        $mockResponse = new MockResponse(json_encode([
            'id' => 'bit.ly/tagged123',
            'long_url' => 'https://example.com/tagged',
            'tags' => ['campaign:1', 'company:5'],
        ]));

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BitlyService($httpClient, new NullLogger());

        $bitlink = $service->createShortLink(
            'https://example.com/tagged',
            self::API_KEY,
            'Tagged Link',
            ['campaign:1', 'company:5']
        );

        $this->assertSame('bit.ly/tagged123', $bitlink);
    }

    public function testCreateShortLinkFailure(): void
    {
        $mockResponse = new MockResponse('', ['http_code' => 400]);

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BitlyService($httpClient, new NullLogger());

        $bitlink = $service->createShortLink(
            'invalid-url',
            self::API_KEY
        );

        $this->assertNull($bitlink);
    }

    public function testGetClickStats(): void
    {
        $mockResponse = new MockResponse(json_encode([
            'total_clicks' => 150,
            'link_clicks' => [
                ['date' => '2024-01-15', 'clicks' => 50],
                ['date' => '2024-01-16', 'clicks' => 100],
            ],
        ]));

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BitlyService($httpClient, new NullLogger());

        $stats = $service->getClickStats('bit.ly/test123', self::API_KEY);

        $this->assertSame(150, $stats['total_clicks']);
        $this->assertCount(2, $stats['clicks']);
        $this->assertSame('2024-01-15', $stats['clicks'][0]['date']);
        $this->assertSame(50, $stats['clicks'][0]['clicks']);
    }

    public function testGetClickStatsEmpty(): void
    {
        $mockResponse = new MockResponse(json_encode([
            'total_clicks' => 0,
            'link_clicks' => [],
        ]));

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BitlyService($httpClient, new NullLogger());

        $stats = $service->getClickStats('bit.ly/noclick', self::API_KEY);

        $this->assertSame(0, $stats['total_clicks']);
        $this->assertEmpty($stats['clicks']);
    }

    public function testGetClicksByCountry(): void
    {
        $mockResponse = new MockResponse(json_encode([
            'metrics' => [
                ['value' => 'FR', 'clicks' => 100],
                ['value' => 'US', 'clicks' => 50],
                ['value' => 'GB', 'clicks' => 25],
            ],
        ]));

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BitlyService($httpClient, new NullLogger());

        $clicksByCountry = $service->getClicksByCountry('bit.ly/test123', self::API_KEY);

        $this->assertCount(3, $clicksByCountry);
        $this->assertSame('FR', $clicksByCountry[0]['country']);
        $this->assertSame(100, $clicksByCountry[0]['clicks']);
    }

    public function testGetClicksByCountryFailure(): void
    {
        $mockResponse = new MockResponse('', ['http_code' => 404]);

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BitlyService($httpClient, new NullLogger());

        $clicksByCountry = $service->getClicksByCountry('bit.ly/notfound', self::API_KEY);

        $this->assertEmpty($clicksByCountry);
    }

    public function testGetBitlinkInfo(): void
    {
        $mockResponse = new MockResponse(json_encode([
            'id' => 'bit.ly/test123',
            'long_url' => 'https://example.com/original',
            'title' => 'Test Link',
            'created_at' => '2024-01-15T10:00:00Z',
        ]));

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BitlyService($httpClient, new NullLogger());

        $info = $service->getBitlinkInfo('bit.ly/test123', self::API_KEY);

        $this->assertIsArray($info);
        $this->assertSame('bit.ly/test123', $info['id']);
        $this->assertSame('https://example.com/original', $info['long_url']);
        $this->assertSame('Test Link', $info['title']);
    }

    public function testGetBitlinkInfoNotFound(): void
    {
        $mockResponse = new MockResponse('', ['http_code' => 404]);

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BitlyService($httpClient, new NullLogger());

        $info = $service->getBitlinkInfo('bit.ly/notfound', self::API_KEY);

        $this->assertNull($info);
    }
}
