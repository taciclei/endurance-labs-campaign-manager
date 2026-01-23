<?php

declare(strict_types=1);

namespace App\Settings\Domain\Model\ValueObject;

/**
 * Value Object representing maintenance mode configuration.
 *
 * Encapsulates both the enabled/disabled status and optional maintenance message.
 */
final readonly class MaintenanceMode
{
    private function __construct(
        private bool $enabled,
        private ?string $message,
    ) {
    }

    /**
     * Create MaintenanceMode with enabled status.
     */
    public static function enabled(string $message): self
    {
        $trimmedMessage = trim($message);
        if ($trimmedMessage === '') {
            throw new \InvalidArgumentException('Maintenance message cannot be empty when maintenance is enabled');
        }

        return new self(true, $trimmedMessage);
    }

    /**
     * Create MaintenanceMode with disabled status.
     */
    public static function disabled(): self
    {
        return new self(false, null);
    }

    /**
     * Create MaintenanceMode from boolean and optional message.
     *
     * @throws \InvalidArgumentException If enabled but message is empty
     */
    public static function fromValues(bool $enabled, ?string $message): self
    {
        if ($enabled) {
            $trimmedMessage = $message !== null ? trim($message) : '';
            if ($trimmedMessage === '') {
                throw new \InvalidArgumentException('Maintenance message cannot be empty when maintenance is enabled');
            }

            return new self(true, $trimmedMessage);
        }

        return new self(false, null);
    }

    /**
     * Check if maintenance mode is enabled.
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Check if maintenance mode is disabled.
     */
    public function isDisabled(): bool
    {
        return !$this->enabled;
    }

    /**
     * Get the maintenance message (null if disabled).
     */
    public function getMessage(): ?string
    {
        return $this->message;
    }

    /**
     * Get the maintenance message or default fallback.
     */
    public function getMessageOrDefault(string $default = 'Platform is currently under maintenance'): string
    {
        return $this->message ?? $default;
    }

    /**
     * Check equality with another MaintenanceMode.
     */
    public function equals(self $other): bool
    {
        return $this->enabled === $other->enabled
            && $this->message === $other->message;
    }

    /**
     * Convert to array representation.
     *
     * @return array{enabled: bool, message: string|null}
     */
    public function toArray(): array
    {
        return [
            'enabled' => $this->enabled,
            'message' => $this->message,
        ];
    }
}
