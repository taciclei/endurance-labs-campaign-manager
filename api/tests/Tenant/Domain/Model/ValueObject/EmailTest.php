<?php

declare(strict_types=1);

namespace App\Tests\Tenant\Domain\Model\ValueObject;

use App\Tenant\Domain\Model\ValueObject\Email;
use PHPUnit\Framework\TestCase;

final class EmailTest extends TestCase
{
    public function testFromStringCreatesEmailValueObject(): void
    {
        $email = Email::fromString('test@example.com');

        $this->assertInstanceOf(Email::class, $email);
        $this->assertSame('test@example.com', $email->toString());
    }

    public function testThrowsExceptionForInvalidEmailFormat(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid email address: invalid-email');

        Email::fromString('invalid-email');
    }

    public function testThrowsExceptionForTooLongEmail(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Email address is too long (max 255 characters)');

        $longEmail = str_repeat('a', 245) . '@example.com'; // 245 + 12 = 257 chars
        Email::fromString($longEmail);
    }

    public function testEqualsReturnsTrueForSameEmail(): void
    {
        $email1 = Email::fromString('test@example.com');
        $email2 = Email::fromString('test@example.com');

        $this->assertTrue($email1->equals($email2));
    }

    public function testEqualsReturnsFalseForDifferentEmail(): void
    {
        $email1 = Email::fromString('test1@example.com');
        $email2 = Email::fromString('test2@example.com');

        $this->assertFalse($email1->equals($email2));
    }

    public function testToStringMagicMethod(): void
    {
        $email = Email::fromString('test@example.com');

        $this->assertSame('test@example.com', (string) $email);
    }

    public function testAcceptsValidEmailFormats(): void
    {
        $validEmails = [
            'simple@example.com',
            'very.common@example.com',
            'user+tag@example.co.uk',
            'user_name@example.com',
            'x@example.com',
            'test.email.with+symbol@example4u.net',
        ];

        foreach ($validEmails as $validEmail) {
            $email = Email::fromString($validEmail);
            $this->assertSame($validEmail, $email->toString());
        }
    }
}
