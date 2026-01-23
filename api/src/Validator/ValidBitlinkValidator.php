<?php

declare(strict_types=1);

namespace App\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

/**
 * Validateur pour le format Bitlink.
 *
 * Formats acceptés:
 * - bit.ly/xxxxx (format standard)
 * - j.mp/xxxxx (format court alternatif de Bitly)
 * - domaine-personnalisé.com/xxxxx (domaine custom)
 */
class ValidBitlinkValidator extends ConstraintValidator
{
    /**
     * Pattern pour valider un Bitlink.
     * Accepte: bit.ly/xxx, j.mp/xxx, ou n'importe quel domaine avec /xxx
     */
    private const BITLINK_PATTERN = '/^[a-zA-Z0-9.-]+\/[a-zA-Z0-9_-]+$/';

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ValidBitlink) {
            throw new UnexpectedTypeException($constraint, ValidBitlink::class);
        }

        // null et empty string sont valides (utilisez NotBlank si requis)
        if (null === $value || '' === $value) {
            return;
        }

        if (!\is_string($value)) {
            throw new UnexpectedValueException($value, 'string');
        }

        // Vérifie le format du Bitlink
        if (!preg_match(self::BITLINK_PATTERN, $value)) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ value }}', $value)
                ->addViolation();
        }
    }
}
