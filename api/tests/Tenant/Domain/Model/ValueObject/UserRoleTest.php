<?php

declare(strict_types=1);

namespace App\Tests\Tenant\Domain\Model\ValueObject;

use App\Tenant\Domain\Model\ValueObject\UserRole;
use PHPUnit\Framework\TestCase;

final class UserRoleTest extends TestCase
{
    public function testFromStringCreatesUserRoleValueObject(): void
    {
        $role = UserRole::fromString('ROLE_USER');

        $this->assertInstanceOf(UserRole::class, $role);
        $this->assertSame('ROLE_USER', $role->toString());
    }

    public function testThrowsExceptionForInvalidRole(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid role: INVALID_ROLE');

        UserRole::fromString('INVALID_ROLE');
    }

    public function testStaticFactoryMethods(): void
    {
        $this->assertSame('ROLE_USER', UserRole::user()->toString());
        $this->assertSame('ROLE_ADMIN', UserRole::admin()->toString());
        $this->assertSame('ROLE_SUPER_ADMIN', UserRole::superAdmin()->toString());
        $this->assertSame('OIDC_USER', UserRole::oidcUser()->toString());
        $this->assertSame('OIDC_ADMIN', UserRole::oidcAdmin()->toString());
        $this->assertSame('OIDC_SUPER_ADMIN', UserRole::oidcSuperAdmin()->toString());
    }

    public function testEqualsReturnsTrueForSameRole(): void
    {
        $role1 = UserRole::admin();
        $role2 = UserRole::fromString('ROLE_ADMIN');

        $this->assertTrue($role1->equals($role2));
    }

    public function testEqualsReturnsFalseForDifferentRole(): void
    {
        $role1 = UserRole::user();
        $role2 = UserRole::admin();

        $this->assertFalse($role1->equals($role2));
    }

    public function testIsSuperAdminReturnsTrueForSuperAdminRoles(): void
    {
        $this->assertTrue(UserRole::superAdmin()->isSuperAdmin());
        $this->assertTrue(UserRole::oidcSuperAdmin()->isSuperAdmin());
    }

    public function testIsSuperAdminReturnsFalseForOtherRoles(): void
    {
        $this->assertFalse(UserRole::user()->isSuperAdmin());
        $this->assertFalse(UserRole::admin()->isSuperAdmin());
        $this->assertFalse(UserRole::oidcUser()->isSuperAdmin());
        $this->assertFalse(UserRole::oidcAdmin()->isSuperAdmin());
    }

    public function testIsAdminReturnsTrueForAdminRoles(): void
    {
        $this->assertTrue(UserRole::admin()->isAdmin());
        $this->assertTrue(UserRole::oidcAdmin()->isAdmin());
        $this->assertTrue(UserRole::superAdmin()->isAdmin()); // Super admin is also admin
        $this->assertTrue(UserRole::oidcSuperAdmin()->isAdmin());
    }

    public function testIsAdminReturnsFalseForUserRoles(): void
    {
        $this->assertFalse(UserRole::user()->isAdmin());
        $this->assertFalse(UserRole::oidcUser()->isAdmin());
    }

    public function testToStringMagicMethod(): void
    {
        $role = UserRole::admin();

        $this->assertSame('ROLE_ADMIN', (string) $role);
    }

    public function testAcceptsAllValidRoles(): void
    {
        $validRoles = [
            'ROLE_USER',
            'ROLE_ADMIN',
            'ROLE_SUPER_ADMIN',
            'OIDC_USER',
            'OIDC_ADMIN',
            'OIDC_SUPER_ADMIN',
        ];

        foreach ($validRoles as $validRole) {
            $role = UserRole::fromString($validRole);
            $this->assertSame($validRole, $role->toString());
        }
    }
}
