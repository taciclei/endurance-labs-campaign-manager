<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\ApiPlatform\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\Validator\Exception\ValidationException;
use App\CampaignManagement\Domain\Event\ChannelAdded;
use App\CampaignManagement\Domain\Model\Channel;
use App\CampaignManagement\Domain\Model\ValueObject\ChannelType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * API Platform Processor for creating channels.
 *
 * Manually creates Channel entity from JSON request and validates before persistence.
 * Dispatches ChannelAdded domain event after successful creation.
 */
final readonly class CreateChannelProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator,
        private EventDispatcherInterface $eventDispatcher,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        // Get the request from context
        $request = $context['request'] ?? throw new \RuntimeException('No request in context');
        if (!$request instanceof \Symfony\Component\HttpFoundation\Request) {
            throw new \RuntimeException('Invalid request object');
        }

        // Parse the JSON body
        $requestData = json_decode($request->getContent(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException('Invalid JSON: ' . json_last_error_msg());
        }

        // Create a new Channel entity
        $channel = new Channel();

        // Set properties based on denormalization groups (Channel:write:admin)
        if (isset($requestData['name'])) {
            $channel->setName($requestData['name']);
        }

        // Type is required - validate and set as string (workaround for Value Object deserialization issue)
        if (isset($requestData['type'])) {
            // Validate the type string
            if (!in_array($requestData['type'], ChannelType::getValidTypes(), true)) {
                throw new \RuntimeException(sprintf(
                    'Invalid channel type "%s". Valid types are: %s',
                    $requestData['type'],
                    implode(', ', ChannelType::getValidTypes())
                ));
            }
            $channel->setTypeValue($requestData['type']);
        } else {
            // Default to 'web' type if not specified
            $channel->setTypeValue(ChannelType::WEB);
        }

        if (isset($requestData['targetUrl'])) {
            $channel->setTargetUrl($requestData['targetUrl']);
        }
        if (isset($requestData['bitlink'])) {
            $channel->setBitlink($requestData['bitlink']);
        }
        if (isset($requestData['description'])) {
            $channel->setDescription($requestData['description']);
        }

        // Handle campaign relationship (IRI)
        if (isset($requestData['campaign'])) {
            // Extract ID from IRI (e.g., "/admin/campaigns/1" -> 1)
            $campaignIri = $requestData['campaign'];
            if (preg_match('/\/(\d+)$/', $campaignIri, $matches)) {
                $campaignId = (int) $matches[1];
                $campaign = $this->entityManager->getRepository(\App\CampaignManagement\Domain\Model\Campaign::class)->find($campaignId);
                if ($campaign) {
                    $channel->setCampaign($campaign);
                }
            }
        }

        // Validate the channel entity
        $violations = $this->validator->validate($channel);
        if (count($violations) > 0) {
            throw new ValidationException($violations);
        }

        // Persist the new channel
        $this->entityManager->persist($channel);
        $this->entityManager->flush();

        // Dispatch ChannelAdded domain event
        $event = new ChannelAdded(
            channelId: $channel->getId(),
            channelName: $channel->getName(),
            channelType: $channel->getType()->getValue(),
            campaignId: $channel->getCampaign()->getId(),
            campaignName: $channel->getCampaign()->getName(),
            targetUrl: $channel->getTargetUrl(),
            bitlink: $channel->getBitlink(),
            addedAt: $channel->getCreatedAt(),
            addedBy: $this->security->getUser()?->getId(),
        );

        $this->eventDispatcher->dispatch($event, ChannelAdded::NAME);

        return $channel;
    }
}
