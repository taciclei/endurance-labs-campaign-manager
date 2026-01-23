<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\EventSubscriber;

use App\Tenant\Domain\Event\UserInvited;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Event subscriber for UserInvited domain event.
 *
 * Logs user invitation events. Can be extended for additional actions:
 * - Send invitation email via Brevo with activation link
 * - Generate temporary password or magic link
 * - Set user status to "pending_activation"
 * - Track invitation in analytics
 */
final readonly class UserInvitedSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private LoggerInterface $logger,
        // Future: private BrevoService $brevoService,
        // Future: private TokenGenerator $tokenGenerator,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            UserInvited::class => 'onUserInvited',
        ];
    }

    public function onUserInvited(UserInvited $event): void
    {
        $this->logger->info('User invited', [
            'user_id' => $event->userId,
            'email' => $event->email,
            'occurred_on' => $event->occurredOn->format(\DateTimeInterface::ATOM),
        ]);

        // Future: Send invitation email
        // $activationToken = $this->tokenGenerator->generate();
        // $this->brevoService->sendInvitationEmail($event->email, $activationToken);

        // Future: Track in analytics
        // $this->analyticsService->trackUserInvitation($event->userId, $event->email);
    }
}
