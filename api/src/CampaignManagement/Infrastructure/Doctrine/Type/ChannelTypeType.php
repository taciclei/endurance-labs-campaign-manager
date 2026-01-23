<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\Doctrine\Type;

use App\CampaignManagement\Domain\Model\ValueObject\ChannelType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Doctrine custom type for ChannelType Value Object.
 *
 * Handles conversion between database string and ChannelType object.
 */
final class ChannelTypeType extends Type
{
    public const NAME = 'channel_type';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL($column);
    }

    /**
     * @param mixed $value
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): ?ChannelType
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof ChannelType) {
            return $value;
        }

        return ChannelType::fromString((string) $value);
    }

    /**
     * @param mixed $value
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof ChannelType) {
            return $value->getValue();
        }

        // Fallback for string values
        return (string) $value;
    }

    public function getName(): string
    {
        return self::NAME;
    }

    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
