<?php

declare(strict_types=1);

namespace App\Settings\Infrastructure\Sylius\Factory;

use App\Settings\Domain\Model\Settings;
use App\Settings\Domain\Model\SettingsInterface;
use App\Settings\Domain\Model\ValueObject\InstanceName;
use Sylius\Component\Resource\Factory\FactoryInterface;

/**
 * Factory for creating Settings instances (Sylius compatible).
 *
 * @implements FactoryInterface<SettingsInterface>
 */
final class SettingsFactory implements FactoryInterface
{
    /**
     * Create a new Settings instance with default values.
     */
    public function createNew(): SettingsInterface
    {
        return Settings::create(
            InstanceName::fromString('Endurance Labs Campaign Manager')
        );
    }
}
