<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\Validator\Constraints;

use App\CampaignManagement\Domain\Model\ValueObject\CampaignStatus;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

/**
 * Validator for ValidCampaignStatus constraint.
 *
 * Validates both string values and CampaignStatus objects.
 */
final class ValidCampaignStatusValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ValidCampaignStatus) {
            throw new UnexpectedTypeException($constraint, ValidCampaignStatus::class);
        }

        // Null and empty values are valid (use NotNull/NotBlank for required validation)
        if (null === $value || '' === $value) {
            return;
        }

        // If it's already a CampaignStatus object, it's valid (constructor validates it)
        if ($value instanceof CampaignStatus) {
            return;
        }

        // If it's a string, try to create a CampaignStatus from it
        if (is_string($value)) {
            try {
                CampaignStatus::fromString($value);
                // If no exception thrown, the value is valid
                return;
            } catch (\InvalidArgumentException $e) {
                // Invalid status - will add violation below
            }
        } else {
            throw new UnexpectedValueException($value, 'string or CampaignStatus');
        }

        // Add violation if we reached here
        $this->context->buildViolation($constraint->message)
            ->setParameter('{{ value }}', $this->formatValue($value))
            ->setParameter('{{ choices }}', implode(', ', CampaignStatus::getValidStatuses()))
            ->setCode(ValidCampaignStatus::class)
            ->addViolation();
    }
}
