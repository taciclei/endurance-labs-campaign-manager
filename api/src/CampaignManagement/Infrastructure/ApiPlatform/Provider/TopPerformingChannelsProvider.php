<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\ApiPlatform\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\CampaignManagement\Application\Query\GetTopPerformingChannels\GetTopPerformingChannelsHandler;
use App\CampaignManagement\Application\Query\GetTopPerformingChannels\GetTopPerformingChannelsQuery;
use App\CampaignManagement\Infrastructure\ApiPlatform\Dto\TopChannelsDto;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * State Provider for top performing channels endpoint.
 *
 * Exposes GetTopPerformingChannelsHandler via API Platform.
 */
final readonly class TopPerformingChannelsProvider implements ProviderInterface
{
    public function __construct(
        private GetTopPerformingChannelsHandler $handler,
        private RequestStack $requestStack,
    ) {}

    /**
     * @return array<TopChannelsDto>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $request = $this->requestStack->getCurrentRequest();

        if ($request === null) {
            throw new \RuntimeException('No request available');
        }

        // Parse query parameters
        $companyId = $request->query->get('companyId')
            ? (int) $request->query->get('companyId')
            : null;

        $campaignId = $request->query->get('campaignId')
            ? (int) $request->query->get('campaignId')
            : null;

        $limit = $request->query->getInt('limit', 10);

        $startDate = $request->query->get('startDate')
            ? new \DateTimeImmutable($request->query->get('startDate'))
            : null;

        $endDate = $request->query->get('endDate')
            ? new \DateTimeImmutable($request->query->get('endDate'))
            : null;

        // Read 'typeValue' from query params (matches Channel entity property name)
        $channelType = $request->query->get('typeValue');

        // Execute Query Handler
        $query = new GetTopPerformingChannelsQuery(
            companyId: $companyId,
            campaignId: $campaignId,
            limit: $limit,
            startDate: $startDate,
            endDate: $endDate,
            channelType: $channelType,
        );

        $results = $this->handler->__invoke($query);

        // Transform to API Platform DTOs
        return array_map(
            fn($result) => TopChannelsDto::fromQueryResult($result),
            $results
        );
    }
}
