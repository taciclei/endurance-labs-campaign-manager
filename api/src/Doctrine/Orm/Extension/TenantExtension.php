<?php

declare(strict_types=1);

namespace App\Doctrine\Orm\Extension;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\CampaignManagement\Domain\Model\Campaign;
use App\CampaignManagement\Domain\Model\Channel;
use App\Tenant\Domain\Model\User;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Extension Doctrine pour le filtrage multi-tenant.
 *
 * Filtre automatiquement les entités en fonction de la company de l'utilisateur.
 * Les Super Admins voient toutes les données.
 */
final readonly class TenantExtension implements QueryCollectionExtensionInterface, QueryItemExtensionInterface
{
    public function __construct(private Security $security)
    {
    }

    public function applyToCollection(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        ?Operation $operation = null,
        array $context = [],
    ): void {
        $this->addWhere($queryBuilder, $resourceClass);
    }

    public function applyToItem(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        array $identifiers,
        ?Operation $operation = null,
        array $context = [],
    ): void {
        $this->addWhere($queryBuilder, $resourceClass);
    }

    private function addWhere(QueryBuilder $queryBuilder, string $resourceClass): void
    {
        // Ne filtre que pour Campaign et Channel
        if (!\in_array($resourceClass, [Campaign::class, Channel::class], true)) {
            return;
        }

        /** @var User|null $user */
        $user = $this->security->getUser();

        // Si pas d'utilisateur connecté, on ne filtre pas (géré par la sécurité API Platform)
        if (!$user instanceof User) {
            return;
        }

        // Les Super Admins voient toutes les données
        if ($this->security->isGranted('OIDC_SUPER_ADMIN')) {
            return;
        }

        // Si l'utilisateur n'a pas de company, on ne retourne rien
        if (!$user->getCompany()) {
            $queryBuilder->andWhere('1 = 0');

            return;
        }

        $rootAlias = $queryBuilder->getRootAliases()[0];

        // Pour Campaign : filtrer directement par company
        if ($resourceClass === Campaign::class) {
            $queryBuilder
                ->andWhere(\sprintf('%s.company = :userCompany', $rootAlias))
                ->setParameter('userCompany', $user->getCompany());

            return;
        }

        // Pour Channel : filtrer via campaign.company
        if ($resourceClass === Channel::class) {
            $queryBuilder
                ->innerJoin(\sprintf('%s.campaign', $rootAlias), 'campaign')
                ->andWhere('campaign.company = :userCompany')
                ->setParameter('userCompany', $user->getCompany());

            return;
        }
    }
}
