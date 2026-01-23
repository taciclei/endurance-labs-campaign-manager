<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\Doctrine\Repository;

use App\CampaignManagement\Domain\Model\Campaign;
use App\CampaignManagement\Domain\Model\CampaignInterface;
use App\CampaignManagement\Domain\Model\Channel;
use App\CampaignManagement\Domain\Model\ChannelInterface;
use App\CampaignManagement\Domain\Model\ValueObject\Bitlink;
use App\CampaignManagement\Domain\Repository\ChannelRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;

/**
 * Doctrine implementation of ChannelRepositoryInterface.
 *
 * Extends Sylius EntityRepository for standard CRUD operations.
 */
final class ChannelRepository extends EntityRepository implements ChannelRepositoryInterface
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct($entityManager, $entityManager->getClassMetadata(Channel::class));
    }

    /**
     * @return array<ChannelInterface>
     */
    public function findByCampaign(CampaignInterface $campaign): array
    {
        return $this->createQueryBuilder('ch')
            ->where('ch.campaign = :campaign')
            ->setParameter('campaign', $campaign)
            ->orderBy('ch.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByBitlink(Bitlink $bitlink): ?ChannelInterface
    {
        return $this->findOneBy(['bitlink' => $bitlink]);
    }

    /**
     * @return array<ChannelInterface>
     */
    public function findAllWithBitlinks(): array
    {
        return $this->createQueryBuilder('ch')
            ->where('ch.bitlink IS NOT NULL')
            ->andWhere('ch.bitlink != :empty')
            ->setParameter('empty', '')
            ->orderBy('ch.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
