<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * Constraint for validating CampaignStatus Value Object.
 *
 * Accepts both string values and CampaignStatus objects.
 *
 * @Annotation
 * @Target({"PROPERTY", "METHOD", "ANNOTATION"})
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final class ValidCampaignStatus extends Constraint
{
    public string $message = 'Invalid campaign status "{{ value }}". Valid statuses are: {{ choices }}.';
}
