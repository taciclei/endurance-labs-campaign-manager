<?php

declare(strict_types=1);

namespace App\Bitly\Infrastructure\Factory;

use App\Bitly\Domain\Model\ValueObject\BitlyApiKey;
use App\Settings\Domain\Model\Settings;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Factory to create BitlyApiKey from Settings entity.
 *
 * Retrieves the Bitly API key from the database and converts it to a Value Object.
 */
final readonly class BitlyApiKeyFactory
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Get BitlyApiKey from Settings.
     *
     * @throws \RuntimeException If Settings entity not found or API key not configured
     */
    public function create(): BitlyApiKey
    {
        $settings = $this->entityManager->getRepository(Settings::class)->findOneBy([]);

        if ($settings === null) {
            throw new \RuntimeException('Settings entity not found. Please configure application settings.');
        }

        $apiKey = $settings->getBitlyApiKey();

        if ($apiKey === null || $apiKey === '') {
            throw new \RuntimeException('Bitly API key not configured in Settings. Please add your Bitly API key.');
        }

        return BitlyApiKey::fromString($apiKey);
    }

    /**
     * Magic method to allow service to be invoked as BitlyApiKey directly.
     *
     * Allows: $apiKey = $bitlyApiKeyFactory();
     */
    public function __invoke(): BitlyApiKey
    {
        return $this->create();
    }
}
