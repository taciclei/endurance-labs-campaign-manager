<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\ApiPlatform\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\Validator\Exception\ValidationException;
use App\CampaignManagement\Domain\Model\Channel;
use App\CampaignManagement\Domain\Model\ValueObject\ChannelType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * API Platform Processor for updating channels.
 *
 * Manually updates Channel entity from JSON request and validates before persistence.
 */
final readonly class UpdateChannelProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        assert($data instanceof Channel);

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

        // Update properties based on denormalization groups (Channel:write:admin)
        if (isset($requestData['name'])) {
            $data->setName($requestData['name']);
        }
        if (isset($requestData['type'])) {
            // Validate the type string (workaround for Value Object deserialization issue)
            if (!in_array($requestData['type'], ChannelType::getValidTypes(), true)) {
                throw new \RuntimeException(sprintf(
                    'Invalid channel type "%s". Valid types are: %s',
                    $requestData['type'],
                    implode(', ', ChannelType::getValidTypes())
                ));
            }
            $data->setTypeValue($requestData['type']);
        }
        if (isset($requestData['targetUrl'])) {
            $data->setTargetUrl($requestData['targetUrl']);
        }
        if (isset($requestData['bitlink'])) {
            $data->setBitlink($requestData['bitlink']);
        }
        if (isset($requestData['description'])) {
            $data->setDescription($requestData['description']);
        }

        // Handle campaign relationship (IRI) if provided
        if (isset($requestData['campaign'])) {
            $campaignIri = $requestData['campaign'];
            if (preg_match('/\/(\d+)$/', $campaignIri, $matches)) {
                $campaignId = (int) $matches[1];
                $campaign = $this->entityManager->getRepository(\App\CampaignManagement\Domain\Model\Campaign::class)->find($campaignId);
                if ($campaign) {
                    $data->setCampaign($campaign);
                }
            }
        }

        // Validate the channel entity
        $violations = $this->validator->validate($data);
        if (count($violations) > 0) {
            throw new ValidationException($violations);
        }

        // Persist changes (timestamps auto-updated by TimestampableSubscriber)
        $this->entityManager->persist($data);
        $this->entityManager->flush();

        return $data;
    }
}
