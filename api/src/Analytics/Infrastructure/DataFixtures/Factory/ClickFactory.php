<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\DataFixtures\Factory;

use App\Analytics\Domain\Model\Click;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\ChannelFactory;
use Zenstruck\Foundry\Persistence\PersistentProxyObjectFactory;

/**
 * Foundry Factory for Click domain model.
 *
 * @extends PersistentProxyObjectFactory<Click>
 */
final class ClickFactory extends PersistentProxyObjectFactory
{
    /**
     * @return array<string, mixed>
     */
    protected function defaults(): array
    {
        return [
            'channel' => ChannelFactory::randomOrCreate(),
            'clickedAt' => \DateTimeImmutable::createFromMutable(
                self::faker()->dateTimeBetween('-30 days', 'now')
            ),
            'count' => self::faker()->numberBetween(1, 100),
            'country' => self::faker()->optional(0.7)->countryCode(),
        ];
    }

    public static function class(): string
    {
        return Click::class;
    }

    /**
     * Create a click for today.
     */
    public function today(): self
    {
        return $this->with([
            'clickedAt' => new \DateTimeImmutable('today'),
        ]);
    }

    /**
     * Create a click for a specific date.
     */
    public function onDate(\DateTimeImmutable $date): self
    {
        return $this->with([
            'clickedAt' => $date,
        ]);
    }

    /**
     * Create a click from a specific country.
     */
    public function fromCountry(string $countryCode): self
    {
        return $this->with([
            'country' => $countryCode,
        ]);
    }
}
