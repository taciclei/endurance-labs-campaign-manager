<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\DataFixtures\Factory;

use App\Tenant\Domain\Model\User;
use App\Tenant\Domain\Model\ValueObject\Email;
use Zenstruck\Foundry\Persistence\PersistentProxyObjectFactory;

/**
 * Foundry Factory for User domain model.
 *
 * @extends PersistentProxyObjectFactory<User>
 */
final class TenantUserFactory extends PersistentProxyObjectFactory
{
    /**
     * @return array<string, mixed>
     */
    protected function defaults(): array
    {
        return [
            'email' => self::faker()->unique()->email(),
            'firstName' => self::faker()->firstName(),
            'lastName' => self::faker()->lastName(),
            'company' => TenantCompanyFactory::randomOrCreate(),
            'roles' => ['OIDC_USER'], // Default role, can be overridden via with() in specific factory methods
            'active' => self::faker()->boolean(95), // 95% active
        ];
    }

    protected function initialize(): static
    {
        return $this
            ->afterInstantiate(function(User $user): void {
                // Ensure email is validated through Value Object
                if ($user->getEmail()) {
                    $email = Email::fromString($user->getEmail());
                    $user->setEmail($email->toString());
                }

                // Force roles via setter (Foundry sets via reflection, bypassing setter)
                // Use reflection to get current roles value set by Foundry
                $reflection = new \ReflectionClass($user);
                $rolesProperty = $reflection->getProperty('roles');
                $rolesProperty->setAccessible(true);
                $roles = $rolesProperty->getValue($user);

                // Re-apply via setter to ensure consistency
                if (is_array($roles) && !empty($roles)) {
                    $user->setRoles($roles);
                }
            });
    }

    public static function class(): string
    {
        return User::class;
    }

    /**
     * Create a Super Admin user.
     *
     * NOTE: Must use create() instead of createOne() for roles to work properly.
     * Example: TenantUserFactory::new()->asSuperAdmin()->create()
     */
    public function asSuperAdmin(): self
    {
        return $this->with([
            'roles' => ['OIDC_SUPER_ADMIN', 'OIDC_USER'],
            'company' => null, // Super Admins don't belong to a company
            'active' => true,
        ]);
    }

    /**
     * Create a standard client user.
     *
     * NOTE: Must use create() instead of createOne() for roles to work properly.
     * Example: TenantUserFactory::new()->asClient()->create()
     */
    public function asClient(): self
    {
        return $this->with([
            'roles' => ['OIDC_USER'],
            'active' => true,
        ]);
    }

    /**
     * Create an inactive user (pending invitation acceptance).
     */
    public function asInactive(): self
    {
        return $this->with([
            'active' => false,
        ]);
    }
}
