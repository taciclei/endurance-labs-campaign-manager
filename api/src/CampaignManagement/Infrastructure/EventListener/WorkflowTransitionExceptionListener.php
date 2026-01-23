<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\EventListener;

use App\CampaignManagement\Domain\Exception\WorkflowTransitionException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Converts WorkflowTransitionException to proper HTTP error response.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: 1000)]
final readonly class WorkflowTransitionExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if (!$exception instanceof WorkflowTransitionException) {
            return;
        }

        // Create a JSON-LD error response compatible with API Platform
        $response = new JsonResponse([
            '@context' => '/contexts/Error',
            '@type' => 'hydra:Error',
            'hydra:title' => 'An error occurred',
            'hydra:description' => $exception->getMessage(),
            'detail' => $exception->getMessage(),
            'status' => 500,
            'type' => '/errors/500',
        ], 500);

        $response->headers->set('Content-Type', 'application/problem+json; charset=utf-8');

        $event->setResponse($response);
        $event->stopPropagation(); // Prevent other listeners from overriding our response
    }
}
