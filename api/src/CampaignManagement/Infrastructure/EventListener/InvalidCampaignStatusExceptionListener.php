<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Converts InvalidArgumentException from CampaignStatus to proper HTTP error response.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: 1000)]
final readonly class InvalidCampaignStatusExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        // Only handle InvalidArgumentException from CampaignStatus
        if (!$exception instanceof \InvalidArgumentException) {
            return;
        }

        // Check if it's from CampaignStatus (message contains "Invalid campaign status")
        if (!str_contains($exception->getMessage(), 'Invalid campaign status')) {
            return;
        }

        // Create a validation error response compatible with API Platform
        $response = new JsonResponse([
            '@context' => '/contexts/ConstraintViolation',
            '@type' => 'ConstraintViolation',
            'status' => 422,
            'violations' => [
                [
                    'propertyPath' => 'status',
                    'message' => $exception->getMessage(),
                ],
            ],
            'detail' => $exception->getMessage(),
            'type' => '/validation_errors/422',
            'title' => 'An error occurred',
        ], 422);

        $response->headers->set('Content-Type', 'application/problem+json; charset=utf-8');

        $event->setResponse($response);
        $event->stopPropagation();
    }
}
