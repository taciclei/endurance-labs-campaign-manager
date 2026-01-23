<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;

/**
 * Doctrine Event Listener to preserve createdAt timestamps during UPDATE operations.
 *
 * This listener prevents API Platform's denormalizer from accidentally setting
 * createdAt to NULL during PUT/PATCH requests by restoring the original value
 * if it detects an attempt to change it to NULL.
 */
#[AsDoctrineListener(event: Events::preUpdate)]
class PreserveTimestampsListener
{
    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();

        // Check if entity has a createdAt field that's being changed
        if ($args->hasChangedField('createdAt')) {
            $newValue = $args->getNewValue('createdAt');
            $oldValue = $args->getOldValue('createdAt');

            // If createdAt is being set to NULL, restore the original value
            if ($newValue === null && $oldValue !== null) {
                $args->setNewValue('createdAt', $oldValue);
            }
        }
    }
}
