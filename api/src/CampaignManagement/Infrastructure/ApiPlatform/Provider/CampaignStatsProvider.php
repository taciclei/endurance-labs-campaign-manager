<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\ApiPlatform\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\CampaignManagement\Application\Query\GetCampaignStats\GetCampaignStatsHandler;
use App\CampaignManagement\Application\Query\GetCampaignStats\GetCampaignStatsQuery;
use App\CampaignManagement\Infrastructure\ApiPlatform\Dto\CampaignStatsDto;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * State Provider for campaign statistics endpoint.
 *
 * Exposes GetCampaignStatsHandler via API Platform.
 */
final readonly class CampaignStatsProvider implements ProviderInterface
{
    public function __construct(
        private GetCampaignStatsHandler $handler,
        private RequestStack $requestStack,
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?CampaignStatsDto
    {
        $campaignId = (int) $uriVariables['id'];
        $request = $this->requestStack->getCurrentRequest();

        if ($request === null) {
            throw new \RuntimeException('No request available');
        }

        // Parse query parameters
        $startDate = $request->query->get('startDate')
            ? new \DateTimeImmutable($request->query->get('startDate'))
            : null;

        $endDate = $request->query->get('endDate')
            ? new \DateTimeImmutable($request->query->get('endDate'))
            : null;

        $includeChannelBreakdown = $request->query->getBoolean('includeChannels', true);
        $includeGeographicData = $request->query->getBoolean('includeGeo', false);

        // Execute Query Handler
        $query = new GetCampaignStatsQuery(
            campaignId: $campaignId,
            startDate: $startDate,
            endDate: $endDate,
            includeChannelBreakdown: $includeChannelBreakdown,
            includeGeographicData: $includeGeographicData,
        );

        $result = $this->handler->__invoke($query);

        // Transform to API Platform DTO
        return CampaignStatsDto::fromQueryResult($result);
    }
}
