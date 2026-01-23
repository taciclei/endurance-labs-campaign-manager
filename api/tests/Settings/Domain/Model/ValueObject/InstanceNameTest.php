<?php

declare(strict_types=1);

namespace App\Tests\Settings\Domain\Model\ValueObject;

use App\Settings\Domain\Model\ValueObject\InstanceName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for InstanceName Value Object.
 */
final class InstanceNameTest extends TestCase
{
    #[Test]
    public function it_creates_instance_name_from_valid_string(): void
    {
        $instanceName = InstanceName::fromString('Endurance Labs Campaign Manager');

        self::assertInstanceOf(InstanceName::class, $instanceName);
        self::assertSame('Endurance Labs Campaign Manager', $instanceName->toString());
    }

    #[Test]
    public function it_trims_whitespace_from_instance_name(): void
    {
        $instanceName = InstanceName::fromString('  Endurance Labs Platform  ');

        self::assertSame('Endurance Labs Platform', $instanceName->toString());
    }

    #[Test]
    #[DataProvider('invalidInstanceNamesProvider')]
    public function it_throws_exception_for_invalid_instance_name(string $invalidName, string $expectedMessage): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        InstanceName::fromString($invalidName);
    }

    public static function invalidInstanceNamesProvider(): iterable
    {
        yield 'empty string' => ['', 'Instance name cannot be empty'];
        yield 'only whitespace' => ['   ', 'Instance name cannot be empty'];
        yield 'too long' => [str_repeat('a', 256), 'Instance name cannot exceed 255 characters'];
    }

    #[Test]
    public function it_compares_two_instance_names_for_equality(): void
    {
        $name1 = InstanceName::fromString('Platform A');
        $name2 = InstanceName::fromString('Platform A');
        $name3 = InstanceName::fromString('Platform B');

        self::assertTrue($name1->equals($name2));
        self::assertFalse($name1->equals($name3));
    }

    #[Test]
    public function it_accepts_maximum_length_name(): void
    {
        $maxLengthName = str_repeat('a', 255);
        $instanceName = InstanceName::fromString($maxLengthName);

        self::assertSame($maxLengthName, $instanceName->toString());
    }

    #[Test]
    public function it_preserves_special_characters(): void
    {
        $nameWithSpecialChars = 'Endurance Labs™ Campaign & Analytics Manager - v2.0';
        $instanceName = InstanceName::fromString($nameWithSpecialChars);

        self::assertSame($nameWithSpecialChars, $instanceName->toString());
    }

    #[Test]
    public function it_is_immutable(): void
    {
        $instanceName = InstanceName::fromString('Original Name');

        // Attempting to modify via reflection should not be possible (readonly)
        $reflection = new \ReflectionClass($instanceName);
        $property = $reflection->getProperty('value');

        self::assertTrue($property->isReadOnly());
    }
}
