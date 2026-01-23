<?php

declare(strict_types=1);

namespace App\Analytics\Infrastructure\Sylius\Factory;

use App\Analytics\Domain\Model\Click;
use App\Analytics\Domain\Model\ClickInterface;
use App\CampaignManagement\Domain\Model\ChannelInterface;
use Sylius\Component\Resource\Factory\FactoryInterface;

/**
 * Click Factory implementing Sylius FactoryInterface.
 *
 * Provides factory methods for creating Click instances.
 */
class ClickFactory implements FactoryInterface
{
    public function createNew(): ClickInterface
    {
        return new Click();
    }

    /**
     * Create a new click with full details.
     */
    public function createWithDetails(
        ChannelInterface $channel,
        \DateTimeImmutable $clickedAt,
        int $count = 1,
        ?string $country = null
    ): ClickInterface {
        $click = new Click();
        $click->setChannel($channel);
        $click->setClickedAt($clickedAt);
        $click->setCount($count);

        if ($country !== null) {
            $click->setCountry($country);
        }

        return $click;
    }

    /**
     * Create a click from Bitly API data.
     *
     * @param array<string, mixed> $bitlyData
     */
    public function createFromBitlyData(
        ChannelInterface $channel,
        array $bitlyData
    ): ClickInterface {
        $clickedAt = isset($bitlyData['date'])
            ? new \DateTimeImmutable($bitlyData['date'])
            : new \DateTimeImmutable();

        $count = (int) ($bitlyData['clicks'] ?? $bitlyData['count'] ?? 1);
        $country = $bitlyData['country'] ?? null;

        return $this->createWithDetails(
            $channel,
            $clickedAt,
            $count,
            $country
        );
    }
}
