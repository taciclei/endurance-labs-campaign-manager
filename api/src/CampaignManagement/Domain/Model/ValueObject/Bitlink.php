<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Model\ValueObject;

/**
 * Bitlink Value Object.
 *
 * Represents a valid Bitly shortened link.
 * Validates format: bit.ly/xxxxx or https://bit.ly/xxxxx
 *
 * @immutable
 */
final readonly class Bitlink implements \Stringable, \JsonSerializable
{
    private const BITLY_DOMAIN = 'bit.ly';
    private const BITLY_PATTERN = '/^(?:https?:\/\/)?(?:www\.)?bit\.ly\/[a-zA-Z0-9_-]+$/';

    /**
     * @throws \InvalidArgumentException if bitlink format is invalid
     */
    private function __construct(
        private string $value
    ) {
        if (!$this->isValidFormat($value)) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Invalid Bitlink format: "%s". Expected format: bit.ly/xxxxx or https://bit.ly/xxxxx',
                    $value
                )
            );
        }
    }

    /**
     * Create a Bitlink from a string value.
     *
     * @throws \InvalidArgumentException if bitlink format is invalid
     */
    public static function fromString(string $value): self
    {
        return new self($value);
    }

    /**
     * Create a Bitlink from URL components.
     *
     * @param string $shortCode The short code part (e.g., "abc123")
     * @param bool $withProtocol Whether to include https:// prefix
     */
    public static function fromShortCode(string $shortCode, bool $withProtocol = true): self
    {
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $shortCode)) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Invalid short code: "%s". Must contain only alphanumeric characters, hyphens, and underscores.',
                    $shortCode
                )
            );
        }

        $url = $withProtocol
            ? "https://" . self::BITLY_DOMAIN . "/{$shortCode}"
            : self::BITLY_DOMAIN . "/{$shortCode}";

        return new self($url);
    }

    private function isValidFormat(string $value): bool
    {
        return preg_match(self::BITLY_PATTERN, $value) === 1;
    }

    /**
     * Get the raw bitlink value.
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Get the full URL with https:// protocol.
     */
    public function getFullUrl(): string
    {
        // If already has protocol, return as-is
        if (str_starts_with($this->value, 'http://') || str_starts_with($this->value, 'https://')) {
            return $this->value;
        }

        // Add https:// prefix
        return 'https://' . $this->value;
    }

    /**
     * Get the short code part (e.g., "abc123" from "bit.ly/abc123").
     */
    public function getShortCode(): string
    {
        // Remove protocol if present
        $url = preg_replace('/^https?:\/\//', '', $this->value);

        // Extract short code after bit.ly/
        if (preg_match('/bit\.ly\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
            return $matches[1];
        }

        throw new \RuntimeException('Failed to extract short code from Bitlink');
    }

    /**
     * Get the domain (always bit.ly).
     */
    public function getDomain(): string
    {
        return self::BITLY_DOMAIN;
    }

    /**
     * Check if this bitlink equals another.
     */
    public function equals(self $other): bool
    {
        // Normalize both to full URLs for comparison
        return $this->getFullUrl() === $other->getFullUrl();
    }

    /**
     * Check if this bitlink has the https:// protocol.
     */
    public function hasProtocol(): bool
    {
        return str_starts_with($this->value, 'http://') || str_starts_with($this->value, 'https://');
    }

    /**
     * Get a version with https:// protocol.
     */
    public function withProtocol(): self
    {
        if ($this->hasProtocol()) {
            return $this;
        }

        return new self('https://' . $this->value);
    }

    /**
     * Get a version without protocol (just bit.ly/xxxxx).
     */
    public function withoutProtocol(): self
    {
        $url = preg_replace('/^https?:\/\//', '', $this->value);
        return new self($url);
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function jsonSerialize(): string
    {
        return $this->value;
    }

    /**
     * Get display-friendly version (without www if present).
     */
    public function getDisplayValue(): string
    {
        return str_replace('www.', '', $this->value);
    }

    /**
     * Create a clickable HTML link.
     *
     * @param string|null $text Link text (defaults to the bitlink itself)
     * @param array $attributes Additional HTML attributes
     */
    public function toHtmlLink(?string $text = null, array $attributes = []): string
    {
        $url = $this->getFullUrl();
        $linkText = $text ?? $this->getDisplayValue();

        $attrs = '';
        foreach ($attributes as $key => $value) {
            $attrs .= sprintf(' %s="%s"', htmlspecialchars($key), htmlspecialchars($value));
        }

        return sprintf('<a href="%s"%s>%s</a>', htmlspecialchars($url), $attrs, htmlspecialchars($linkText));
    }
}
