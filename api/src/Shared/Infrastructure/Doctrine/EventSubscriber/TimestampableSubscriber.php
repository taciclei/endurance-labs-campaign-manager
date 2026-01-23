<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine\EventSubscriber;

use App\Shared\Domain\Model\TimestampableTrait;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PreFlushEventArgs;
use Doctrine\ORM\Events;

/**
 * Doctrine event subscriber that automatically updates timestamps.
 *
 * This subscriber listens to the PreFlush event and updates the `updatedAt`
 * timestamp for all entities that use the TimestampableTrait.
 */
#[AsDoctrineListener(event: Events::preFlush)]
final readonly class TimestampableSubscriber
{
    public function preFlush(PreFlushEventArgs $args): void
    {
        $entityManager = $args->getObjectManager();
        $unitOfWork = $entityManager->getUnitOfWork();

        // Get all entities scheduled for update
        foreach ($unitOfWork->getScheduledEntityUpdates() as $entity) {
            // Check if entity uses TimestampableTrait
            $reflection = new \ReflectionClass($entity);
            $traits = $this->getAllTraits($reflection);

            if (in_array(TimestampableTrait::class, $traits, true)) {
                // Call updateTimestamps() if it exists
                if (method_exists($entity, 'updateTimestamps')) {
                    $entity->updateTimestamps();

                    // Recompute changeset for this entity
                    $classMetadata = $entityManager->getClassMetadata($entity::class);
                    $unitOfWork->recomputeSingleEntityChangeSet($classMetadata, $entity);
                }
            }
        }
    }

    /**
     * Get all traits used by a class (including traits from parent classes).
     *
     * @return array<string>
     */
    private function getAllTraits(\ReflectionClass $reflection): array
    {
        $traits = [];

        // Get traits from current class
        foreach ($reflection->getTraits() as $trait) {
            $traits[] = $trait->getName();
            // Recursively get traits used by this trait
            $traits = array_merge($traits, $this->getAllTraits($trait));
        }

        // Get traits from parent class
        $parent = $reflection->getParentClass();
        if ($parent !== false) {
            $traits = array_merge($traits, $this->getAllTraits($parent));
        }

        return array_unique($traits);
    }
}
