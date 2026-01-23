<?php

declare(strict_types=1);

namespace App\Settings\Infrastructure\Doctrine\Repository;

use App\Settings\Domain\Model\Settings;
use App\Settings\Domain\Model\SettingsInterface;
use App\Settings\Domain\Model\ValueObject\InstanceName;
use App\Settings\Domain\Repository\SettingsRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;

/**
 * Doctrine Repository for Settings (Singleton).
 *
 * Extends Sylius EntityRepository for standard CRUD operations.
 */
final class SettingsRepository extends EntityRepository implements SettingsRepositoryInterface
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct($entityManager, $entityManager->getClassMetadata(Settings::class));
    }

    public function getInstance(): SettingsInterface
    {
        // Try to find existing Settings instance
        $settings = $this->findOneBy([]);

        // If no instance exists, create one with defaults
        if ($settings === null) {
            $settings = Settings::create(
                InstanceName::fromString('Endurance Labs Campaign Manager')
            );

            $this->getEntityManager()->persist($settings);
            $this->getEntityManager()->flush();
        }

        return $settings;
    }

    public function save(SettingsInterface $settings): void
    {
        $this->getEntityManager()->persist($settings);
        $this->getEntityManager()->flush();
    }
}
