<?php

declare(strict_types=1);

namespace App\Tests;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase as BaseApiTestCase;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Base test case for API tests with entity manager access.
 */
abstract class ApiTestCase extends BaseApiTestCase
{
    use ApiTestTrait;

    protected function getEntityManager(): EntityManagerInterface
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');

        return $entityManager;
    }
}
