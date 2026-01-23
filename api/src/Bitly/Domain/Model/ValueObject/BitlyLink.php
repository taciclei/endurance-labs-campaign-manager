<?php

declare(strict_types=1);

namespace App\Bitly\Domain\Model\ValueObject;

/**
 * Value Object representing a Bitly short link.
 *
 * Valid formats:
 * - bit.ly/abc123
 * - https://bit.ly/abc123
 * - http://bit.ly/abc123
 *
 * Examples:
 * - bit.ly/3xYz9Qw
 * - https://bit.ly/CampaignQ1
 */
final readonly class BitlyLink
{
    private const string PATTERN = '/^(https?:\/\/)?(bit\.ly|j\.mp)\/[a-zA-Z0-9_-]+$/';

    private function __construct(
        private string $value,
    ) {
    }

    /**
     * Create a BitlyLink from a string.
     *
     * @param string $value The Bitlink string
     * @return self
     *
     * @throws \InvalidArgumentException If format is invalid
     */
    public static function fromString(string $value): self
    {
        $value = trim($value);

        if ($value === '') {
            throw new \InvalidArgumentException('Bitlink cannot be empty');
        }

        if (!preg_match(self::PATTERN, $value)) {
            throw new \InvalidArgumentException(
                sprintf('Invalid Bitlink format: "%s". Expected format: bit.ly/abc123 or https://bit.ly/abc123', $value)
            );
        }

        return new self($value);
    }

    /**
     * Get the full URL (with https://).
     */
    public function toFullUrl(): string
    {
        if (str_starts_with($this->value, 'http://') || str_starts_with($this->value, 'https://')) {
            return $this->value;
        }

        return 'https://' . $this->value;
    }

    /**
     * Get the short form (without protocol).
     *
     * Example: "bit.ly/abc123"
     */
    public function toShortForm(): string
    {
        return preg_replace('/^https?:\/\//', '', $this->value);
    }

    /**
     * Get the Bitlink ID (part after domain).
     *
     * Example: "bit.ly/abc123" -> "abc123"
     */
    public function getId(): string
    {
        $shortForm = $this->toShortForm();
        $parts = explode('/', $shortForm);

        return $parts[1] ?? '';
    }

    /**
     * Get the domain (bit.ly or j.mp).
     */
    public function getDomain(): string
    {
        $shortForm = $this->toShortForm();
        $parts = explode('/', $shortForm);

        return $parts[0] ?? 'bit.ly';
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->toString();
    }

    public function equals(self $other): bool
    {
        return $this->toShortForm() === $other->toShortForm();
    }
}
