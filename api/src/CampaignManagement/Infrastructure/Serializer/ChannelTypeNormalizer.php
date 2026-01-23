<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\Serializer;

use App\CampaignManagement\Domain\Model\ValueObject\ChannelType;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Custom normalizer/denormalizer for ChannelType Value Object.
 *
 * Converts between string (JSON) and ChannelType object (PHP) for API Platform.
 */
final class ChannelTypeNormalizer implements NormalizerInterface, DenormalizerInterface
{
    /**
     * Normalize ChannelType to string for JSON output.
     */
    public function normalize(mixed $object, ?string $format = null, array $context = []): string
    {
        assert($object instanceof ChannelType);

        return $object->getValue();
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof ChannelType;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            ChannelType::class => true,
            'object' => null,
            '*' => false,
        ];
    }

    /**
     * Denormalize string to ChannelType for JSON input.
     */
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): ChannelType
    {
        if (!is_string($data)) {
            throw new \InvalidArgumentException(sprintf(
                'Expected string for ChannelType, got %s',
                get_debug_type($data)
            ));
        }

        return ChannelType::fromString($data);
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return $type === ChannelType::class && is_string($data);
    }
}
