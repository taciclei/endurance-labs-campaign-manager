<?php

declare(strict_types=1);

namespace App\Settings\Domain\Repository;

use App\Settings\Domain\Model\SettingsInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;

/**
 * Repository Interface for Settings (Singleton).
 *
 * Settings is a singleton entity - only ONE instance exists in the database.
 * This repository provides a specialized interface for accessing it.
 */
interface SettingsRepositoryInterface extends RepositoryInterface
{
    /**
     * Get the singleton Settings instance.
     *
     * If no instance exists, creates and persists one with default values.
     * This method ALWAYS returns a Settings instance.
     */
    public function getInstance(): SettingsInterface;

    /**
     * Save/update Settings instance.
     */
    public function save(SettingsInterface $settings): void;
}
