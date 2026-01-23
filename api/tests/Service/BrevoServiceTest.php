<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\BrevoService;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class BrevoServiceTest extends TestCase
{
    private const API_KEY = 'test_brevo_api_key';

    public function testSendTransactionalEmailSuccess(): void
    {
        $mockResponse = new MockResponse(json_encode([
            'messageId' => '<message-id>',
        ]), ['http_code' => 201]);

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BrevoService($httpClient, new NullLogger());

        $result = $service->sendTransactionalEmail(
            self::API_KEY,
            'recipient@example.com',
            'John Doe',
            'Test Subject',
            '<p>Test HTML content</p>'
        );

        $this->assertTrue($result);
    }

    public function testSendTransactionalEmailWithCustomSender(): void
    {
        $mockResponse = new MockResponse(json_encode([
            'messageId' => '<message-id>',
        ]), ['http_code' => 201]);

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BrevoService($httpClient, new NullLogger());

        $result = $service->sendTransactionalEmail(
            self::API_KEY,
            'recipient@example.com',
            'John Doe',
            'Test Subject',
            '<p>Test HTML content</p>',
            'custom@sender.com',
            'Custom Sender'
        );

        $this->assertTrue($result);
    }

    public function testSendTransactionalEmailFailure(): void
    {
        $mockResponse = new MockResponse('', ['http_code' => 400]);

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BrevoService($httpClient, new NullLogger());

        $result = $service->sendTransactionalEmail(
            self::API_KEY,
            'invalid-email',
            'John Doe',
            'Test Subject',
            '<p>Test HTML content</p>'
        );

        $this->assertFalse($result);
    }

    public function testSend2FACodeSuccess(): void
    {
        $mockResponse = new MockResponse(json_encode([
            'messageId' => '<message-id>',
        ]), ['http_code' => 201]);

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BrevoService($httpClient, new NullLogger());

        $result = $service->send2FACode(
            self::API_KEY,
            'user@example.com',
            'John Doe',
            '123456'
        );

        $this->assertTrue($result);
    }

    public function testSend2FACodeFailure(): void
    {
        $mockResponse = new MockResponse('', ['http_code' => 500]);

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BrevoService($httpClient, new NullLogger());

        $result = $service->send2FACode(
            self::API_KEY,
            'user@example.com',
            'John Doe',
            '123456'
        );

        $this->assertFalse($result);
    }

    public function testSendInvitationSuccess(): void
    {
        $mockResponse = new MockResponse(json_encode([
            'messageId' => '<message-id>',
        ]), ['http_code' => 201]);

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BrevoService($httpClient, new NullLogger());

        $result = $service->sendInvitation(
            self::API_KEY,
            'newuser@example.com',
            'Jane Doe',
            'ACME Corp',
            'John Smith',
            'https://example.com/invite/token123'
        );

        $this->assertTrue($result);
    }

    public function testSendCampaignNotificationSuccess(): void
    {
        $mockResponse = new MockResponse(json_encode([
            'messageId' => '<message-id>',
        ]), ['http_code' => 201]);

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BrevoService($httpClient, new NullLogger());

        $result = $service->sendCampaignNotification(
            self::API_KEY,
            'user@example.com',
            'John Doe',
            'Q1 2024 Campaign',
            'https://example.com/campaigns/123'
        );

        $this->assertTrue($result);
    }

    public function testValidateApiKeySuccess(): void
    {
        $mockResponse = new MockResponse(json_encode([
            'email' => 'account@example.com',
            'firstName' => 'John',
            'lastName' => 'Doe',
        ]), ['http_code' => 200]);

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BrevoService($httpClient, new NullLogger());

        $result = $service->validateApiKey(self::API_KEY);

        $this->assertTrue($result);
    }

    public function testValidateApiKeyFailure(): void
    {
        $mockResponse = new MockResponse('', ['http_code' => 401]);

        $httpClient = new MockHttpClient($mockResponse);
        $service = new BrevoService($httpClient, new NullLogger());

        $result = $service->validateApiKey('invalid_key');

        $this->assertFalse($result);
    }
}
