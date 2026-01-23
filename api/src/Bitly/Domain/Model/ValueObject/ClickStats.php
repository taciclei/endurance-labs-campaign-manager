<?php

declare(strict_types=1);

namespace App\Bitly\Domain\Model\ValueObject;

/**
 * Value Object representing click statistics from Bitly API.
 *
 * Contains aggregated click data with date, count, and country information.
 */
final readonly class ClickStats
{
    /**
     * @param array<int, array{date: string, count: int, country: ?string}> $clicks
     */
    private function __construct(
        private int $totalClicks,
        private array $clicks,
    ) {
    }

    /**
     * Create ClickStats from Bitly API response.
     *
     * Expected format:
     * [
     *   'total_clicks' => 1500,
     *   'clicks' => [
     *     ['date' => '2024-01-15', 'count' => 42, 'country' => 'FR'],
     *     ['date' => '2024-01-16', 'count' => 38, 'country' => 'US'],
     *   ]
     * ]
     *
     * @param array<string, mixed> $data Raw API response
     * @return self
     */
    public static function fromApiResponse(array $data): self
    {
        $totalClicks = (int) ($data['total_clicks'] ?? 0);
        $clicks = $data['clicks'] ?? [];

        // Validate and normalize clicks data
        $normalizedClicks = array_map(static function (array $click): array {
            return [
                'date' => $click['date'] ?? '',
                'count' => (int) ($click['count'] ?? 0),
                'country' => isset($click['country']) && $click['country'] !== '' ? (string) $click['country'] : null,
            ];
        }, $clicks);

        return new self($totalClicks, $normalizedClicks);
    }

    /**
     * Create empty ClickStats (no clicks).
     */
    public static function empty(): self
    {
        return new self(0, []);
    }

    /**
     * Get total number of clicks across all dates and countries.
     */
    public function getTotalClicks(): int
    {
        return $this->totalClicks;
    }

    /**
     * Get individual click data points.
     *
     * @return array<int, array{date: string, count: int, country: ?string}>
     */
    public function getClicks(): array
    {
        return $this->clicks;
    }

    /**
     * Check if there are any clicks.
     */
    public function hasClicks(): bool
    {
        return $this->totalClicks > 0;
    }

    /**
     * Get clicks for a specific date.
     *
     * @return array<int, array{date: string, count: int, country: ?string}>
     */
    public function getClicksForDate(string $date): array
    {
        return array_filter($this->clicks, static fn(array $click): bool => $click['date'] === $date);
    }

    /**
     * Get clicks for a specific country.
     *
     * @return array<int, array{date: string, count: int, country: ?string}>
     */
    public function getClicksForCountry(string $country): array
    {
        return array_filter($this->clicks, static fn(array $click): bool => $click['country'] === $country);
    }

    /**
     * Get unique countries in the stats.
     *
     * @return array<int, string>
     */
    public function getCountries(): array
    {
        $countries = array_map(static fn(array $click): ?string => $click['country'], $this->clicks);
        $countries = array_filter($countries, static fn(?string $country): bool => $country !== null);

        return array_values(array_unique($countries));
    }
}
