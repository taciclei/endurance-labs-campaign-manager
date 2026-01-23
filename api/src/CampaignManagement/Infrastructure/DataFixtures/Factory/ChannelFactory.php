<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\DataFixtures\Factory;

use App\CampaignManagement\Domain\Model\Channel;
use App\CampaignManagement\Domain\Model\ValueObject\ChannelType;
use Zenstruck\Foundry\Persistence\PersistentProxyObjectFactory;

/**
 * @extends PersistentProxyObjectFactory<Channel>
 */
final class ChannelFactory extends PersistentProxyObjectFactory
{
    /**
     * @return array<string, mixed>
     */
    protected function defaults(): array
    {
        $channels = ['LinkedIn', 'Twitter', 'Facebook', 'Email', 'Instagram', 'YouTube', 'Blog', 'Newsletter'];

        return [
            'name' => self::faker()->randomElement($channels).' - '.self::faker()->word(),
            'typeValue' => self::faker()->randomElement([
                ChannelType::SOCIAL_MEDIA,
                ChannelType::EMAIL,
                ChannelType::WEB,
            ]),
            'targetUrl' => self::faker()->url(),
            'bitlink' => self::faker()->optional(0.8)->regexify('bit\.ly/[a-zA-Z0-9]{7}'),
            'description' => self::faker()->optional(0.6)->sentence(),
            'campaign' => CampaignFactory::random(),
        ];
    }

    public static function class(): string
    {
        return Channel::class;
    }

    /**
     * Crée un canal LinkedIn.
     */
    public function linkedin(): self
    {
        return $this->with([
            'name' => 'LinkedIn - '.self::faker()->word(),
            'typeValue' => ChannelType::SOCIAL_MEDIA,
            'targetUrl' => 'https://linkedin.com/company/'.self::faker()->slug(),
        ]);
    }

    /**
     * Crée un canal Email.
     */
    public function email(): self
    {
        return $this->with([
            'name' => 'Email Campaign - '.self::faker()->word(),
            'typeValue' => ChannelType::EMAIL,
        ]);
    }

    /**
     * Crée un canal sans Bitlink (pour tester la création automatique).
     */
    public function withoutBitlink(): self
    {
        return $this->with([
            'bitlink' => null,
        ]);
    }
}
