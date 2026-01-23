<?php

declare(strict_types=1);

namespace App\Bitly\Domain\Exception;

/**
 * Exception thrown when Bitly API call fails.
 *
 * Wraps API errors (network issues, rate limits, authentication failures, etc.).
 */
final class BitlyApiException extends \RuntimeException
{
    public static function fromHttpError(int $statusCode, string $message): self
    {
        return new self(
            sprintf('Bitly API error (HTTP %d): %s', $statusCode, $message),
            $statusCode
        );
    }

    public static function fromNetworkError(string $message): self
    {
        return new self(
            sprintf('Bitly API network error: %s', $message)
        );
    }

    public static function fromInvalidResponse(string $message): self
    {
        return new self(
            sprintf('Bitly API invalid response: %s', $message)
        );
    }

    public static function rateLimitExceeded(int $retryAfterSeconds = 0): self
    {
        $message = 'Bitly API rate limit exceeded';
        if ($retryAfterSeconds > 0) {
            $message .= sprintf('. Retry after %d seconds', $retryAfterSeconds);
        }

        return new self($message, 429);
    }

    public static function authenticationFailed(): self
    {
        return new self('Bitly API authentication failed. Check API key', 401);
    }
}
