<?php

declare(strict_types=1);

namespace App\Analytics\Domain\Model\ValueObject;

use Webmozart\Assert\Assert;

/**
 * ClickCount Value Object.
 *
 * Represents a non-negative click count.
 * Immutable value object ensuring data integrity and business rules.
 */
final readonly class ClickCount
{
    private const int MAX_REASONABLE_COUNT = 1_000_000_000; // 1 billion (sanity check)

    private function __construct(private int $count)
    {
        Assert::greaterThanEq($count, 0, 'Click count cannot be negative');
        Assert::lessThanEq(
            $count,
            self::MAX_REASONABLE_COUNT,
            sprintf('Click count exceeds maximum reasonable value (%d)', self::MAX_REASONABLE_COUNT)
        );
    }

    public static function fromInt(int $count): self
    {
        return new self($count);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public static function one(): self
    {
        return new self(1);
    }

    public function toInt(): int
    {
        return $this->count;
    }

    public function __toString(): string
    {
        return (string) $this->count;
    }

    public function equals(self $other): bool
    {
        return $this->count === $other->count;
    }

    public function isZero(): bool
    {
        return $this->count === 0;
    }

    public function isPositive(): bool
    {
        return $this->count > 0;
    }

    /**
     * Add another ClickCount.
     */
    public function add(self $other): self
    {
        return new self($this->count + $other->count);
    }

    /**
     * Increment by a given amount.
     */
    public function increment(int $amount = 1): self
    {
        Assert::greaterThanEq($amount, 0, 'Increment amount must be non-negative');

        return new self($this->count + $amount);
    }

    /**
     * Compare with another ClickCount.
     *
     * @return int -1 if less than, 0 if equal, 1 if greater than
     */
    public function compareTo(self $other): int
    {
        return $this->count <=> $other->count;
    }

    /**
     * Check if this count is greater than another.
     */
    public function isGreaterThan(self $other): bool
    {
        return $this->count > $other->count;
    }

    /**
     * Check if this count is less than another.
     */
    public function isLessThan(self $other): bool
    {
        return $this->count < $other->count;
    }

    /**
     * Get percentage compared to total.
     */
    public function percentageOf(self $total): float
    {
        if ($total->isZero()) {
            return 0.0;
        }

        return round(($this->count / $total->count) * 100, 2);
    }

    /**
     * Format with thousands separator.
     */
    public function format(string $thousandsSeparator = ' '): string
    {
        return number_format($this->count, 0, '', $thousandsSeparator);
    }
}
