<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Model\ValueObject;

/**
 * EmailAddress Value Object.
 *
 * Represents a valid email address with RFC 5322 validation.
 * Email addresses are case-insensitive and normalized to lowercase.
 *
 * @immutable
 */
final readonly class EmailAddress implements \Stringable, \JsonSerializable
{
    private string $value;

    /**
     * @throws \InvalidArgumentException if email format is invalid
     */
    private function __construct(string $email)
    {
        $normalized = strtolower(trim($email));

        if (!$this->isValidEmail($normalized)) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Invalid email address format: "%s"',
                    $email
                )
            );
        }

        $this->value = $normalized;
    }

    /**
     * Create an EmailAddress from a string.
     *
     * @throws \InvalidArgumentException if email format is invalid
     */
    public static function fromString(string $email): self
    {
        return new self($email);
    }

    /**
     * Validate email format using PHP's built-in filter.
     *
     * Uses FILTER_VALIDATE_EMAIL which implements RFC 822 (subset of RFC 5322).
     */
    private function isValidEmail(string $email): bool
    {
        if (empty($email)) {
            return false;
        }

        // Basic PHP validation
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        // Additional checks for common invalid patterns
        // No spaces allowed
        if (str_contains($email, ' ')) {
            return false;
        }

        // Must contain exactly one @
        if (substr_count($email, '@') !== 1) {
            return false;
        }

        // Domain part must have at least one dot
        [$local, $domain] = explode('@', $email);

        if (!str_contains($domain, '.')) {
            return false;
        }

        // Local part and domain part cannot be empty
        if (empty($local) || empty($domain)) {
            return false;
        }

        return true;
    }

    /**
     * Get the email address value (normalized to lowercase).
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Get the local part (before @).
     */
    public function getLocalPart(): string
    {
        return explode('@', $this->value)[0];
    }

    /**
     * Get the domain part (after @).
     */
    public function getDomain(): string
    {
        return explode('@', $this->value)[1];
    }

    /**
     * Check if this email belongs to a specific domain.
     */
    public function hasDomain(string $domain): bool
    {
        return $this->getDomain() === strtolower($domain);
    }

    /**
     * Check if this email matches another email (case-insensitive).
     */
    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * Check if this is a disposable/temporary email domain.
     *
     * Note: This is a basic implementation. For production, consider using
     * a comprehensive disposable email service or library.
     */
    public function isDisposable(): bool
    {
        $disposableDomains = [
            'tempmail.com',
            'throwaway.email',
            'guerrillamail.com',
            'mailinator.com',
            '10minutemail.com',
            'temp-mail.org',
            'fakeinbox.com',
        ];

        return in_array($this->getDomain(), $disposableDomains, true);
    }

    /**
     * Check if this is a common free email provider.
     */
    public function isFreeProvider(): bool
    {
        $freeProviders = [
            'gmail.com',
            'yahoo.com',
            'hotmail.com',
            'outlook.com',
            'live.com',
            'icloud.com',
            'aol.com',
            'protonmail.com',
            'mail.com',
        ];

        return in_array($this->getDomain(), $freeProviders, true);
    }

    /**
     * Get an obfuscated version for display (e.g., "j***n@example.com").
     */
    public function getObfuscated(): string
    {
        $local = $this->getLocalPart();
        $domain = $this->getDomain();

        if (strlen($local) === 1) {
            return substr($local, 0, 1) . '***@' . $domain;
        }

        return substr($local, 0, 1) . '***' . substr($local, -1) . '@' . $domain;
    }

    /**
     * Create a mailto: link.
     *
     * @param string|null $subject Optional subject line
     * @param string|null $body Optional email body
     */
    public function toMailtoLink(?string $subject = null, ?string $body = null): string
    {
        $params = [];

        if ($subject !== null) {
            $params[] = 'subject=' . urlencode($subject);
        }

        if ($body !== null) {
            $params[] = 'body=' . urlencode($body);
        }

        $queryString = !empty($params) ? '?' . implode('&', $params) : '';

        return 'mailto:' . $this->value . $queryString;
    }

    /**
     * Create a clickable HTML link.
     *
     * @param string|null $text Link text (defaults to email address)
     * @param array<string, string> $attributes Additional HTML attributes
     */
    public function toHtmlLink(?string $text = null, array $attributes = []): string
    {
        $linkText = $text ?? $this->value;

        $attrs = '';
        foreach ($attributes as $key => $value) {
            $attrs .= sprintf(' %s="%s"', htmlspecialchars($key), htmlspecialchars($value));
        }

        return sprintf(
            '<a href="mailto:%s"%s>%s</a>',
            htmlspecialchars($this->value),
            $attrs,
            htmlspecialchars($linkText)
        );
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function jsonSerialize(): string
    {
        return $this->value;
    }
}
