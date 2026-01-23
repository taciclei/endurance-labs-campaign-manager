<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\EventSubscriber;

use App\Tenant\Domain\Event\CompanyCreated;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Event subscriber for CompanyCreated domain event.
 *
 * Logs company creation events. Can be extended for additional actions:
 * - Send welcome email to company admin
 * - Create default campaign templates
 * - Initialize analytics dashboard
 * - Notify sales team
 */
final readonly class CompanyCreatedSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private LoggerInterface $logger,
        // Future: private BrevoService $brevoService,
        // Future: private TemplateService $templateService,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CompanyCreated::class => 'onCompanyCreated',
        ];
    }

    public function onCompanyCreated(CompanyCreated $event): void
    {
        $this->logger->info('Company created', [
            'company_id' => $event->companyId,
            'company_name' => $event->name,
            'occurred_on' => $event->occurredOn->format(\DateTimeInterface::ATOM),
        ]);

        // Future: Send welcome email
        // $this->brevoService->sendWelcomeEmail($event->companyId);

        // Future: Create default templates
        // $this->templateService->createDefaultCampaignTemplates($event->companyId);
    }
}
