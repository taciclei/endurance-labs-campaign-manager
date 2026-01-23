<?php

declare(strict_types=1);

namespace App\Bitly\Domain\Port;

use App\Bitly\Domain\Model\ValueObject\BitlyLink;
use App\Bitly\Domain\Model\ValueObject\LongUrl;
use App\Bitly\Domain\Model\ValueObject\ClickStats;

/**
 * Port Interface for Bitly API Gateway (Anticorruption Layer).
 *
 * This interface defines the contract for interacting with the Bitly API,
 * allowing the domain to remain independent of external API implementation details.
 *
 * Pattern: Hexagonal Architecture - Port (driven side)
 * Purpose: Isolate Bitly API dependency from domain logic
 */
interface BitlyGatewayInterface
{
    /**
     * Create a short Bitlink from a long URL.
     *
     * @param LongUrl $longUrl The original URL to shorten
     * @param array<string, mixed> $metadata Optional metadata (title, tags, etc.)
     * @return BitlyLink The created short link
     *
     * @throws \App\Bitly\Domain\Exception\BitlyApiException If API call fails
     * @throws \App\Bitly\Domain\Exception\InvalidUrlException If URL is invalid
     */
    public function createShortLink(LongUrl $longUrl, array $metadata = []): BitlyLink;

    /**
     * Retrieve click statistics for a Bitlink.
     *
     * @param BitlyLink $bitlink The Bitlink to retrieve stats for
     * @param \DateTimeImmutable $startDate Start date for stats period
     * @param \DateTimeImmutable $endDate End date for stats period
     * @param string $unit Time unit for aggregation ('day', 'week', 'month')
     * @return ClickStats Click statistics with aggregated data
     *
     * @throws \App\Bitly\Domain\Exception\BitlyApiException If API call fails
     * @throws \App\Bitly\Domain\Exception\BitlinkNotFoundException If Bitlink doesn't exist
     */
    public function getClickStats(
        BitlyLink $bitlink,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate,
        string $unit = 'day'
    ): ClickStats;

    /**
     * Verify if a Bitlink exists and is accessible.
     *
     * @param BitlyLink $bitlink The Bitlink to verify
     * @return bool True if Bitlink exists and is accessible
     */
    public function verifyBitlink(BitlyLink $bitlink): bool;
}
