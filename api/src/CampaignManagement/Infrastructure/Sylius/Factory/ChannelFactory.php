<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\Sylius\Factory;

use App\CampaignManagement\Domain\Model\CampaignInterface;
use App\CampaignManagement\Domain\Model\Channel;
use App\CampaignManagement\Domain\Model\ChannelInterface;
use Sylius\Component\Resource\Factory\FactoryInterface;

/**
 * Channel Factory implementing Sylius FactoryInterface.
 *
 * Provides factory methods for creating Channel instances.
 */
final class ChannelFactory implements FactoryInterface
{
    public function createNew(): ChannelInterface
    {
        return new Channel();
    }

    /**
     * Create a new channel with full details.
     */
    public function createWithDetails(
        string $name,
        CampaignInterface $campaign,
        string $targetUrl,
        ?string $bitlink = null,
        ?string $channelType = null
    ): ChannelInterface {
        $channel = new Channel();
        $channel->setName($name);
        $channel->setCampaign($campaign);
        $channel->setTargetUrl($targetUrl);

        if ($bitlink !== null) {
            $channel->setBitlink($bitlink);
        }

        if ($channelType !== null) {
            $channel->setChannelType($channelType);
        }

        return $channel;
    }

    /**
     * Create a channel with Bitlink.
     */
    public function createWithBitlink(
        string $name,
        CampaignInterface $campaign,
        string $targetUrl,
        string $bitlink,
        string $channelType = 'web'
    ): ChannelInterface {
        return $this->createWithDetails(
            $name,
            $campaign,
            $targetUrl,
            $bitlink,
            $channelType
        );
    }

    /**
     * Create a channel for social media platforms (LinkedIn, Facebook, Twitter, etc.).
     */
    public function createForSocialMedia(
        string $platformName,
        CampaignInterface $campaign,
        string $targetUrl,
        ?string $bitlink = null
    ): ChannelInterface {
        return $this->createWithDetails(
            $platformName,
            $campaign,
            $targetUrl,
            $bitlink ?? 'bit.ly/' . substr(md5($platformName . $targetUrl), 0, 7),
            'social_media'
        );
    }

    /**
     * Create a channel for email campaigns.
     */
    public function createForEmail(
        string $name,
        CampaignInterface $campaign,
        string $targetUrl,
        ?string $bitlink = null
    ): ChannelInterface {
        return $this->createWithDetails(
            $name,
            $campaign,
            $targetUrl,
            $bitlink ?? 'bit.ly/' . substr(md5('email' . $targetUrl), 0, 7),
            'email'
        );
    }

    /**
     * Create a channel for web/display advertising.
     */
    public function createForWeb(
        string $name,
        CampaignInterface $campaign,
        string $targetUrl,
        ?string $bitlink = null
    ): ChannelInterface {
        return $this->createWithDetails(
            $name,
            $campaign,
            $targetUrl,
            $bitlink ?? 'bit.ly/' . substr(md5('web' . $targetUrl), 0, 7),
            'web'
        );
    }

    /**
     * Create a channel for QR code campaigns.
     */
    public function createForQRCode(
        string $name,
        CampaignInterface $campaign,
        string $targetUrl,
        ?string $bitlink = null
    ): ChannelInterface {
        return $this->createWithDetails(
            $name,
            $campaign,
            $targetUrl,
            $bitlink ?? 'bit.ly/' . substr(md5('qr' . $targetUrl), 0, 7),
            'qr_code'
        );
    }

    /**
     * Create a channel for SMS campaigns.
     */
    public function createForSMS(
        string $name,
        CampaignInterface $campaign,
        string $targetUrl,
        ?string $bitlink = null
    ): ChannelInterface {
        return $this->createWithDetails(
            $name,
            $campaign,
            $targetUrl,
            $bitlink ?? 'bit.ly/' . substr(md5('sms' . $targetUrl), 0, 7),
            'sms'
        );
    }

    /**
     * Create multiple channels at once for a campaign.
     *
     * @param array<array{name: string, targetUrl: string, channelType: string, bitlink?: string}> $channelsData
     * @return array<ChannelInterface>
     */
    public function createMultiple(
        CampaignInterface $campaign,
        array $channelsData
    ): array {
        $channels = [];

        foreach ($channelsData as $data) {
            $channel = $this->createWithDetails(
                $data['name'],
                $campaign,
                $data['targetUrl'],
                $data['bitlink'] ?? 'bit.ly/' . substr(md5($data['name'] . $data['targetUrl']), 0, 7),
                $data['channelType'] ?? 'web'
            );

            $channels[] = $channel;
        }

        return $channels;
    }

    /**
     * Create a standard set of social media channels for a campaign.
     *
     * @return array<ChannelInterface>
     */
    public function createStandardSocialMediaSet(
        CampaignInterface $campaign,
        string $targetUrl
    ): array {
        return [
            $this->createForSocialMedia('LinkedIn', $campaign, $targetUrl),
            $this->createForSocialMedia('Facebook', $campaign, $targetUrl),
            $this->createForSocialMedia('Twitter/X', $campaign, $targetUrl),
            $this->createForSocialMedia('Instagram', $campaign, $targetUrl),
        ];
    }

    /**
     * Create a complete multi-channel campaign setup.
     *
     * @return array<ChannelInterface>
     */
    public function createCompleteChannelMix(
        CampaignInterface $campaign,
        string $targetUrl
    ): array {
        return [
            // Social Media
            $this->createForSocialMedia('LinkedIn', $campaign, $targetUrl),
            $this->createForSocialMedia('Facebook', $campaign, $targetUrl),
            // Email
            $this->createForEmail('Newsletter', $campaign, $targetUrl),
            // Web
            $this->createForWeb('Google Ads', $campaign, $targetUrl),
            // QR Code
            $this->createForQRCode('Flyer QR', $campaign, $targetUrl),
            // SMS
            $this->createForSMS('SMS Campaign', $campaign, $targetUrl),
        ];
    }
}
