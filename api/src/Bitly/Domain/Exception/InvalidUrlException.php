<?php

declare(strict_types=1);

namespace App\Bitly\Domain\Exception;

/**
 * Exception thrown when a URL is invalid for Bitly shortening.
 */
final class InvalidUrlException extends \InvalidArgumentException
{
    public static function malformedUrl(string $url): self
    {
        return new self(
            sprintf('Invalid URL format: "%s"', $url)
        );
    }

    public static function unsupportedProtocol(string $url): self
    {
        return new self(
            sprintf('Unsupported protocol in URL: "%s". Only http:// and https:// are allowed', $url)
        );
    }

    public static function tooLong(string $url, int $maxLength): self
    {
        return new self(
            sprintf('URL is too long (%d characters). Maximum allowed: %d', strlen($url), $maxLength)
        );
    }
}
