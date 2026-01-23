<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Model\ValueObject;

/**
 * ChannelType Value Object.
 *
 * Represents the type/category of a distribution channel.
 * Immutable value object ensuring type safety and validation.
 */
final readonly class ChannelType implements \Stringable, \JsonSerializable
{
    public const SOCIAL_MEDIA = 'social_media';
    public const EMAIL = 'email';
    public const WEB = 'web';
    public const QR_CODE = 'qr_code';
    public const SMS = 'sms';

    private const VALID_TYPES = [
        self::SOCIAL_MEDIA,
        self::EMAIL,
        self::WEB,
        self::QR_CODE,
        self::SMS,
    ];

    /**
     * @throws \InvalidArgumentException if the type is not valid
     */
    private function __construct(
        private string $value
    ) {
        if (!in_array($value, self::VALID_TYPES, true)) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Invalid channel type "%s". Valid types are: %s',
                    $value,
                    implode(', ', self::VALID_TYPES)
                )
            );
        }
    }

    /**
     * Create a SocialMedia channel type.
     * For channels like LinkedIn, Facebook, Twitter, Instagram, etc.
     */
    public static function socialMedia(): self
    {
        return new self(self::SOCIAL_MEDIA);
    }

    /**
     * Create an Email channel type.
     * For email campaigns and newsletters.
     */
    public static function email(): self
    {
        return new self(self::EMAIL);
    }

    /**
     * Create a Web channel type.
     * For web/display advertising, Google Ads, banners, etc.
     */
    public static function web(): self
    {
        return new self(self::WEB);
    }

    /**
     * Create a QR Code channel type.
     * For QR codes on physical materials.
     */
    public static function qrCode(): self
    {
        return new self(self::QR_CODE);
    }

    /**
     * Create an SMS channel type.
     * For SMS marketing campaigns.
     */
    public static function sms(): self
    {
        return new self(self::SMS);
    }

    /**
     * Create from string value.
     *
     * @throws \InvalidArgumentException if the type is not valid
     */
    public static function fromString(string $value): self
    {
        return new self($value);
    }

    /**
     * Get the string value.
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Check if this type equals another.
     */
    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * Check if this is a social media type.
     */
    public function isSocialMedia(): bool
    {
        return $this->value === self::SOCIAL_MEDIA;
    }

    /**
     * Check if this is an email type.
     */
    public function isEmail(): bool
    {
        return $this->value === self::EMAIL;
    }

    /**
     * Check if this is a web type.
     */
    public function isWeb(): bool
    {
        return $this->value === self::WEB;
    }

    /**
     * Check if this is a QR code type.
     */
    public function isQrCode(): bool
    {
        return $this->value === self::QR_CODE;
    }

    /**
     * Check if this is an SMS type.
     */
    public function isSms(): bool
    {
        return $this->value === self::SMS;
    }

    /**
     * Get all valid types.
     *
     * @return array<string>
     */
    public static function getValidTypes(): array
    {
        return self::VALID_TYPES;
    }

    /**
     * Convert to string for serialization and display.
     */
    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * Get a human-readable label.
     */
    public function getLabel(): string
    {
        return match ($this->value) {
            self::SOCIAL_MEDIA => 'Social Media',
            self::EMAIL => 'Email',
            self::WEB => 'Web',
            self::QR_CODE => 'QR Code',
            self::SMS => 'SMS',
        };
    }

    /**
     * Serialize to JSON.
     */
    public function jsonSerialize(): string
    {
        return $this->value;
    }
}
