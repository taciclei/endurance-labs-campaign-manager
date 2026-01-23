<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Model\ValueObject;

/**
 * DateRange Value Object.
 *
 * Represents a period between two dates with validation.
 * Ensures business rules like end date >= start date.
 *
 * @immutable
 */
final readonly class DateRange
{
    /**
     * @throws \InvalidArgumentException if end date is before start date
     */
    private function __construct(
        private ?\DateTimeImmutable $startDate,
        private ?\DateTimeImmutable $endDate
    ) {
        // Business rule: end date must be >= start date
        if ($startDate !== null && $endDate !== null && $endDate < $startDate) {
            throw new \InvalidArgumentException(
                sprintf(
                    'End date (%s) cannot be before start date (%s)',
                    $endDate->format('Y-m-d'),
                    $startDate->format('Y-m-d')
                )
            );
        }
    }

    /**
     * Create a DateRange from two dates.
     *
     * @throws \InvalidArgumentException if end date is before start date
     */
    public static function create(
        ?\DateTimeImmutable $startDate,
        ?\DateTimeImmutable $endDate
    ): self {
        return new self($startDate, $endDate);
    }

    /**
     * Create a DateRange from string dates.
     *
     * @param string|null $startDate Format: Y-m-d
     * @param string|null $endDate Format: Y-m-d
     * @throws \InvalidArgumentException if dates are invalid or end < start
     */
    public static function fromStrings(?string $startDate, ?string $endDate): self
    {
        $start = $startDate ? new \DateTimeImmutable($startDate) : null;
        $end = $endDate ? new \DateTimeImmutable($endDate) : null;

        return new self($start, $end);
    }

    /**
     * Create an empty/null DateRange.
     */
    public static function empty(): self
    {
        return new self(null, null);
    }

    /**
     * Create a DateRange for a specific duration from a start date.
     *
     * @param \DateTimeImmutable $startDate
     * @param \DateInterval $duration
     */
    public static function fromStartAndDuration(\DateTimeImmutable $startDate, \DateInterval $duration): self
    {
        $endDate = $startDate->add($duration);
        return new self($startDate, $endDate);
    }

    /**
     * Create a DateRange for a specific number of days.
     *
     * @param \DateTimeImmutable $startDate
     * @param int $days
     */
    public static function fromStartAndDays(\DateTimeImmutable $startDate, int $days): self
    {
        if ($days < 0) {
            throw new \InvalidArgumentException('Number of days must be >= 0');
        }

        $endDate = $startDate->modify("+{$days} days");
        return new self($startDate, $endDate);
    }

    public function getStartDate(): ?\DateTimeImmutable
    {
        return $this->startDate;
    }

    public function getEndDate(): ?\DateTimeImmutable
    {
        return $this->endDate;
    }

    /**
     * Check if this date range is empty (both dates are null).
     */
    public function isEmpty(): bool
    {
        return $this->startDate === null && $this->endDate === null;
    }

    /**
     * Check if this date range is complete (both dates are set).
     */
    public function isComplete(): bool
    {
        return $this->startDate !== null && $this->endDate !== null;
    }

    /**
     * Check if this date range has only a start date.
     */
    public function isOpenEnded(): bool
    {
        return $this->startDate !== null && $this->endDate === null;
    }

    /**
     * Get the duration in days between start and end date.
     *
     * @return int|null Number of days, or null if range is not complete
     */
    public function getDurationInDays(): ?int
    {
        if (!$this->isComplete()) {
            return null;
        }

        return $this->startDate->diff($this->endDate)->days;
    }

    /**
     * Check if a given date is within this range (inclusive).
     */
    public function contains(\DateTimeImmutable $date): bool
    {
        if (!$this->isComplete()) {
            return false;
        }

        return $date >= $this->startDate && $date <= $this->endDate;
    }

    /**
     * Check if this date range is currently active (today is within the range).
     */
    public function isCurrentlyActive(): bool
    {
        $now = new \DateTimeImmutable('now', $this->startDate?->getTimezone() ?? new \DateTimeZone('UTC'));
        return $this->contains($now);
    }

    /**
     * Check if this date range is in the past (end date has passed).
     */
    public function isInPast(): bool
    {
        if ($this->endDate === null) {
            return false;
        }

        $now = new \DateTimeImmutable('now', $this->endDate->getTimezone());
        return $this->endDate < $now;
    }

    /**
     * Check if this date range is in the future (start date hasn't arrived).
     */
    public function isInFuture(): bool
    {
        if ($this->startDate === null) {
            return false;
        }

        $now = new \DateTimeImmutable('now', $this->startDate->getTimezone());
        return $this->startDate > $now;
    }

    /**
     * Check if this date range overlaps with another.
     */
    public function overlaps(self $other): bool
    {
        if (!$this->isComplete() || !$other->isComplete()) {
            return false;
        }

        return $this->startDate <= $other->endDate && $other->startDate <= $this->endDate;
    }

    /**
     * Check if this date range equals another.
     */
    public function equals(self $other): bool
    {
        $startEquals = ($this->startDate === null && $other->startDate === null)
            || ($this->startDate !== null && $other->startDate !== null && $this->startDate == $other->startDate);

        $endEquals = ($this->endDate === null && $other->endDate === null)
            || ($this->endDate !== null && $other->endDate !== null && $this->endDate == $other->endDate);

        return $startEquals && $endEquals;
    }

    /**
     * Get a human-readable representation of the date range.
     */
    public function format(string $dateFormat = 'Y-m-d'): string
    {
        if ($this->isEmpty()) {
            return 'No date range';
        }

        if ($this->isOpenEnded()) {
            return sprintf('From %s (open-ended)', $this->startDate->format($dateFormat));
        }

        if ($this->startDate === null && $this->endDate !== null) {
            return sprintf('Until %s', $this->endDate->format($dateFormat));
        }

        return sprintf(
            '%s to %s',
            $this->startDate->format($dateFormat),
            $this->endDate->format($dateFormat)
        );
    }

    /**
     * Convert to array representation.
     *
     * @return array{startDate: string|null, endDate: string|null}
     */
    public function toArray(): array
    {
        return [
            'startDate' => $this->startDate?->format('Y-m-d'),
            'endDate' => $this->endDate?->format('Y-m-d'),
        ];
    }

    public function __toString(): string
    {
        return $this->format();
    }
}
