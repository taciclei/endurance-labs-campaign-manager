<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Model\ValueObject;

/**
 * CampaignStatus Value Object.
 *
 * Represents the current state/lifecycle status of a campaign.
 * Immutable value object ensuring type safety and validation.
 */
final readonly class CampaignStatus implements \Stringable, \JsonSerializable
{
    public const DRAFT = 'draft';
    public const ACTIVE = 'active';
    public const PAUSED = 'paused';
    public const COMPLETED = 'completed';
    public const ARCHIVED = 'archived';

    private const VALID_STATUSES = [
        self::DRAFT,
        self::ACTIVE,
        self::PAUSED,
        self::COMPLETED,
        self::ARCHIVED,
    ];

    /**
     * @throws \InvalidArgumentException if the status is not valid
     */
    private function __construct(
        private string $value
    ) {
        if (!in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Invalid campaign status "%s". Valid statuses are: %s',
                    $value,
                    implode(', ', self::VALID_STATUSES)
                )
            );
        }
    }

    /**
     * Create a Draft campaign status.
     * Initial state when a campaign is created.
     */
    public static function draft(): self
    {
        return new self(self::DRAFT);
    }

    /**
     * Create an Active campaign status.
     * Campaign is currently running.
     */
    public static function active(): self
    {
        return new self(self::ACTIVE);
    }

    /**
     * Create a Paused campaign status.
     * Campaign is temporarily stopped but can be resumed.
     */
    public static function paused(): self
    {
        return new self(self::PAUSED);
    }

    /**
     * Create a Completed campaign status.
     * Campaign has finished successfully.
     */
    public static function completed(): self
    {
        return new self(self::COMPLETED);
    }

    /**
     * Create an Archived campaign status.
     * Campaign is archived for historical purposes.
     */
    public static function archived(): self
    {
        return new self(self::ARCHIVED);
    }

    /**
     * Create from string value.
     *
     * @throws \InvalidArgumentException if the status is not valid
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
     * Check if this status equals another.
     */
    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * Check if this is a draft status.
     */
    public function isDraft(): bool
    {
        return $this->value === self::DRAFT;
    }

    /**
     * Check if this is an active status.
     */
    public function isActive(): bool
    {
        return $this->value === self::ACTIVE;
    }

    /**
     * Check if this is a paused status.
     */
    public function isPaused(): bool
    {
        return $this->value === self::PAUSED;
    }

    /**
     * Check if this is a completed status.
     */
    public function isCompleted(): bool
    {
        return $this->value === self::COMPLETED;
    }

    /**
     * Check if this is an archived status.
     */
    public function isArchived(): bool
    {
        return $this->value === self::ARCHIVED;
    }

    /**
     * Check if campaign is running (active or paused).
     * Useful for business logic that affects running campaigns.
     */
    public function isRunning(): bool
    {
        return $this->value === self::ACTIVE || $this->value === self::PAUSED;
    }

    /**
     * Check if campaign has ended (completed or archived).
     */
    public function hasEnded(): bool
    {
        return $this->value === self::COMPLETED || $this->value === self::ARCHIVED;
    }

    /**
     * Check if campaign can be modified.
     * Only draft campaigns can be freely modified.
     */
    public function canBeModified(): bool
    {
        return $this->value === self::DRAFT;
    }

    /**
     * Get all valid statuses.
     *
     * @return array<string>
     */
    public static function getValidStatuses(): array
    {
        return self::VALID_STATUSES;
    }

    /**
     * Convert to string for serialization and display.
     */
    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * Specify data which should be serialized to JSON.
     */
    public function jsonSerialize(): string
    {
        return $this->value;
    }

    /**
     * Get a human-readable label.
     */
    public function getLabel(): string
    {
        return match ($this->value) {
            self::DRAFT => 'Draft',
            self::ACTIVE => 'Active',
            self::PAUSED => 'Paused',
            self::COMPLETED => 'Completed',
            self::ARCHIVED => 'Archived',
        };
    }

    /**
     * Get a color code for UI representation.
     */
    public function getColor(): string
    {
        return match ($this->value) {
            self::DRAFT => 'gray',
            self::ACTIVE => 'green',
            self::PAUSED => 'yellow',
            self::COMPLETED => 'blue',
            self::ARCHIVED => 'zinc',
        };
    }
}
