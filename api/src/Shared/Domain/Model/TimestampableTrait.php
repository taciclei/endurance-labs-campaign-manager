<?php

declare(strict_types=1);

namespace App\Shared\Domain\Model;

use ApiPlatform\Metadata\ApiProperty;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Ignore;

/**
 * Trait to add timestamp fields to entities (replaces Sylius TimestampableTrait).
 *
 * This trait provides both the properties AND Doctrine ORM mapping annotations
 * for createdAt and updatedAt fields, along with lifecycle callbacks to
 * automatically populate timestamps.
 *
 * Usage:
 * ```php
 * use App\Shared\Domain\Model\TimestampableTrait;
 *
 * #[ORM\HasLifecycleCallbacks]
 * class MyEntity
 * {
 *     use TimestampableTrait;
 * }
 * ```
 */
trait TimestampableTrait
{
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[ApiProperty(writable: false)]
    #[Ignore]
    protected ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    #[ApiProperty(writable: false)]
    #[Ignore]
    protected ?\DateTimeImmutable $updatedAt = null;

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    #[Ignore]
    public function setCreatedAt(?\DateTimeInterface $createdAt): void
    {
        $this->createdAt = $createdAt instanceof \DateTimeImmutable
            ? $createdAt
            : ($createdAt ? \DateTimeImmutable::createFromInterface($createdAt) : null);
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    #[Ignore]
    public function setUpdatedAt(?\DateTimeInterface $updatedAt): void
    {
        $this->updatedAt = $updatedAt instanceof \DateTimeImmutable
            ? $updatedAt
            : ($updatedAt ? \DateTimeImmutable::createFromInterface($updatedAt) : null);
    }

    /**
     * Helper method to update the updatedAt timestamp.
     * This is called automatically when entities are modified.
     */
    protected function updateTimestamps(): void
    {
        $this->updatedAt = new \DateTimeImmutable();

        if ($this->createdAt === null) {
            $this->createdAt = new \DateTimeImmutable();
        }
    }

    /**
     * Doctrine lifecycle callback executed before entity is persisted for the first time.
     * Automatically sets createdAt and updatedAt timestamps.
     */
    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        if ($this->createdAt === null) {
            $this->createdAt = new \DateTimeImmutable();
        }
        if ($this->updatedAt === null) {
            $this->updatedAt = new \DateTimeImmutable();
        }
    }
}
