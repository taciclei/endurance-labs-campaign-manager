<?php

declare(strict_types=1);

namespace App\Tests\Tenant\Domain\Model\ValueObject;

use App\Tenant\Domain\Model\ValueObject\CompanyName;
use PHPUnit\Framework\TestCase;

final class CompanyNameTest extends TestCase
{
    public function testFromStringCreatesCompanyNameValueObject(): void
    {
        $companyName = CompanyName::fromString('Acme Corporation');

        $this->assertInstanceOf(CompanyName::class, $companyName);
        $this->assertSame('Acme Corporation', $companyName->toString());
    }

    public function testThrowsExceptionForEmptyName(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Company name cannot be empty');

        CompanyName::fromString('');
    }

    public function testThrowsExceptionForWhitespaceOnlyName(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Company name cannot be empty');

        CompanyName::fromString('   ');
    }

    public function testThrowsExceptionForTooShortName(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Company name must be at least 2 characters long');

        CompanyName::fromString('A');
    }

    public function testThrowsExceptionForTooLongName(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Company name is too long (max 255 characters)');

        $longName = str_repeat('A', 256);
        CompanyName::fromString($longName);
    }

    public function testEqualsReturnsTrueForSameName(): void
    {
        $name1 = CompanyName::fromString('Acme Corporation');
        $name2 = CompanyName::fromString('Acme Corporation');

        $this->assertTrue($name1->equals($name2));
    }

    public function testEqualsReturnsFalseForDifferentName(): void
    {
        $name1 = CompanyName::fromString('Acme Corporation');
        $name2 = CompanyName::fromString('Globex Corporation');

        $this->assertFalse($name1->equals($name2));
    }

    public function testToStringMagicMethod(): void
    {
        $companyName = CompanyName::fromString('Acme Corporation');

        $this->assertSame('Acme Corporation', (string) $companyName);
    }

    public function testAcceptsValidCompanyNames(): void
    {
        $validNames = [
            'AB', // Minimum length
            'Acme Corporation',
            'Endurance Labs Marketing Agency',
            'Tech Solutions & Services Ltd.',
            'François & Associés',
            str_repeat('A', 255), // Maximum length
        ];

        foreach ($validNames as $validName) {
            $companyName = CompanyName::fromString($validName);
            $this->assertSame($validName, $companyName->toString());
        }
    }
}
