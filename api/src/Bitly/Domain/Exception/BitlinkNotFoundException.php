<?php

declare(strict_types=1);

namespace App\Bitly\Domain\Exception;

/**
 * Exception thrown when a Bitlink is not found in Bitly.
 */
final class BitlinkNotFoundException extends \RuntimeException
{
    public static function forBitlink(string $bitlink): self
    {
        return new self(
            sprintf('Bitlink not found: "%s"', $bitlink),
            404
        );
    }
}
