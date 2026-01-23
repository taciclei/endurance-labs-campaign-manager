<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\Serializer;

use App\CampaignManagement\Domain\Model\ValueObject\CampaignStatus;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Custom normalizer/denormalizer for CampaignStatus Value Object.
 *
 * Converts between string (JSON) and CampaignStatus object (PHP) for API Platform.
 */
final class CampaignStatusNormalizer implements NormalizerInterface, DenormalizerInterface
{
    /**
     * Normalize CampaignStatus to string for JSON output.
     */
    public function normalize(mixed $object, ?string $format = null, array $context = []): string
    {
        assert($object instanceof CampaignStatus);

        return $object->getValue();
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof CampaignStatus;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            CampaignStatus::class => true,
            'object' => null,
            '*' => false,
        ];
    }

    /**
     * Denormalize string to CampaignStatus for JSON input.
     */
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): CampaignStatus
    {
        if (!is_string($data)) {
            throw new \InvalidArgumentException(sprintf(
                'Expected string for CampaignStatus, got %s',
                get_debug_type($data)
            ));
        }

        return CampaignStatus::fromString($data);
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return $type === CampaignStatus::class && is_string($data);
    }
}
