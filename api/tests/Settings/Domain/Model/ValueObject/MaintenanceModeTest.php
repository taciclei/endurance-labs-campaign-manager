<?php

declare(strict_types=1);

namespace App\Tests\Settings\Domain\Model\ValueObject;

use App\Settings\Domain\Model\ValueObject\MaintenanceMode;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for MaintenanceMode Value Object.
 */
final class MaintenanceModeTest extends TestCase
{
    #[Test]
    public function it_creates_disabled_maintenance_mode(): void
    {
        $maintenanceMode = MaintenanceMode::disabled();

        self::assertFalse($maintenanceMode->isEnabled());
        self::assertNull($maintenanceMode->getMessage());
    }

    #[Test]
    public function it_creates_enabled_maintenance_mode_with_message(): void
    {
        $message = 'Platform is under maintenance. We will be back soon.';
        $maintenanceMode = MaintenanceMode::enabled($message);

        self::assertTrue($maintenanceMode->isEnabled());
        self::assertSame($message, $maintenanceMode->getMessage());
    }

    #[Test]
    public function it_trims_whitespace_from_maintenance_message(): void
    {
        $message = '  Maintenance in progress  ';
        $maintenanceMode = MaintenanceMode::enabled($message);

        self::assertSame('Maintenance in progress', $maintenanceMode->getMessage());
    }

    #[Test]
    public function it_throws_exception_when_enabling_with_empty_message(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Maintenance message cannot be empty when maintenance is enabled');

        MaintenanceMode::enabled('');
    }

    #[Test]
    public function it_throws_exception_when_enabling_with_whitespace_only_message(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Maintenance message cannot be empty when maintenance is enabled');

        MaintenanceMode::enabled('   ');
    }

    #[Test]
    public function it_converts_to_array(): void
    {
        $enabledMode = MaintenanceMode::enabled('Maintenance message');
        $disabledMode = MaintenanceMode::disabled();

        self::assertSame([
            'enabled' => true,
            'message' => 'Maintenance message',
        ], $enabledMode->toArray());

        self::assertSame([
            'enabled' => false,
            'message' => null,
        ], $disabledMode->toArray());
    }

    #[Test]
    public function it_accepts_long_maintenance_messages(): void
    {
        $longMessage = str_repeat('We are currently performing scheduled maintenance. ', 10);
        $maintenanceMode = MaintenanceMode::enabled($longMessage);

        self::assertTrue($maintenanceMode->isEnabled());
        // Message is trimmed, so remove trailing space from expected value
        self::assertSame(trim($longMessage), $maintenanceMode->getMessage());
    }

    #[Test]
    public function it_preserves_html_in_message(): void
    {
        $htmlMessage = 'Platform is <strong>currently unavailable</strong>.<br>Please try again later.';
        $maintenanceMode = MaintenanceMode::enabled($htmlMessage);

        self::assertSame($htmlMessage, $maintenanceMode->getMessage());
    }

    #[Test]
    public function it_is_immutable(): void
    {
        $maintenanceMode = MaintenanceMode::enabled('Test message');

        // Attempting to modify via reflection should not be possible (readonly)
        $reflection = new \ReflectionClass($maintenanceMode);
        $enabledProperty = $reflection->getProperty('enabled');
        $messageProperty = $reflection->getProperty('message');

        self::assertTrue($enabledProperty->isReadOnly());
        self::assertTrue($messageProperty->isReadOnly());
    }

    #[Test]
    public function disabled_mode_has_null_message(): void
    {
        $maintenanceMode = MaintenanceMode::disabled();

        self::assertNull($maintenanceMode->getMessage());
        self::assertFalse($maintenanceMode->isEnabled());
    }
}
