<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\DataFixtures;

use App\CampaignManagement\Infrastructure\Sylius\Factory\CampaignFactory;
use App\CampaignManagement\Infrastructure\Sylius\Factory\ChannelFactory;
use App\Tenant\Infrastructure\Doctrine\Repository\CompanyRepository;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Realistic campaign fixtures using advanced Sylius factory methods.
 *
 * Creates diverse campaign scenarios:
 * - Active multi-channel campaigns
 * - Completed campaigns with historical data
 * - Ongoing campaigns at different stages
 * - Archived campaigns
 */
final class RealisticCampaignFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(
        private readonly CampaignFactory $campaignFactory,
        private readonly ChannelFactory $channelFactory,
        private readonly CompanyRepository $companyRepository,
    ) {}

    public function load(ObjectManager $manager): void
    {
        // Get first company (created by TenantFixtures)
        $companies = $this->companyRepository->findAll();
        if (empty($companies)) {
            throw new \RuntimeException('No companies found. Please load TenantFixtures first.');
        }

        $company1 = $companies[0];
        $company2 = $companies[1] ?? $company1; // Fallback to first if only one exists

        // Scenario 1: Active multi-channel campaign (Black Friday)
        $blackFriday = $this->campaignFactory->createActive(
            name: 'Black Friday 2026',
            company: $company1,
            description: 'Promotion -50% sur tous les produits'
        );

        // Use complete channel mix (6 channels)
        $channels = $this->channelFactory->createCompleteChannelMix(
            campaign: $blackFriday,
            targetUrl: 'https://shop.example.com/black-friday'
        );

        foreach ($channels as $channel) {
            $manager->persist($channel);
        }

        $manager->persist($blackFriday);

        // Scenario 2: Ongoing campaign with social media focus
        $socialCampaign = $this->campaignFactory->createOngoing(
            name: 'Lancement Produit Q1',
            company: $company1,
            description: 'Lancement nouveau produit innovant',
            daysRunning: 14
        );

        $socialChannels = $this->channelFactory->createStandardSocialMediaSet(
            campaign: $socialCampaign,
            targetUrl: 'https://shop.example.com/new-product'
        );

        foreach ($socialChannels as $channel) {
            $manager->persist($channel);
        }

        $manager->persist($socialCampaign);

        // Scenario 3: Completed campaign (past success)
        $summerSales = $this->campaignFactory->createCompleted(
            name: 'Soldes Été 2025',
            company: $company1,
            description: 'Campagne soldes d\'été réussie',
            endDate: new \DateTimeImmutable('-15 days')
        );

        // Mix of channels
        $summerChannels = [
            $this->channelFactory->createForEmail(
                'Newsletter Soldes',
                $summerSales,
                'https://shop.example.com/summer-sales'
            ),
            $this->channelFactory->createForSocialMedia(
                'LinkedIn - Soldes Pro',
                $summerSales,
                'https://shop.example.com/summer-sales'
            ),
            $this->channelFactory->createForWeb(
                'Google Ads - Soldes',
                $summerSales,
                'https://shop.example.com/summer-sales'
            ),
        ];

        foreach ($summerChannels as $channel) {
            $manager->persist($channel);
        }

        $manager->persist($summerSales);

        // Scenario 4: Paused campaign (needs review)
        $pausedCampaign = $this->campaignFactory->createPaused(
            name: 'Campagne Test A/B',
            company: $company2,
            description: 'Test A/B en pause pour analyse'
        );

        $testChannels = $this->channelFactory->createMultiple($pausedCampaign, [
            [
                'name' => 'Variant A - Email',
                'targetUrl' => 'https://shop.example.com/test-a',
                'channelType' => 'email',
            ],
            [
                'name' => 'Variant B - Email',
                'targetUrl' => 'https://shop.example.com/test-b',
                'channelType' => 'email',
            ],
        ]);

        foreach ($testChannels as $channel) {
            $manager->persist($channel);
        }

        $manager->persist($pausedCampaign);

        // Scenario 5: Archived campaign (old reference)
        $archived = $this->campaignFactory->createArchived(
            name: 'Noël 2024',
            company: $company1,
            description: 'Campagne Noël passée (référence)'
        );

        $xmasChannels = $this->channelFactory->createStandardSocialMediaSet(
            campaign: $archived,
            targetUrl: 'https://shop.example.com/christmas-2024'
        );

        foreach ($xmasChannels as $channel) {
            $manager->persist($channel);
        }

        $manager->persist($archived);

        // Scenario 6: Draft campaign (in preparation)
        $draft = $this->campaignFactory->createDraft(
            name: 'Saint-Valentin 2026',
            company: $company2,
            description: 'Campagne Saint-Valentin en préparation'
        );

        // Draft with planned channels but not yet published
        $valentineChannels = [
            $this->channelFactory->createForEmail(
                'Newsletter Romantique',
                $draft,
                'https://shop.example.com/valentines'
            ),
            $this->channelFactory->createForQRCode(
                'Flyer Magasin',
                $draft,
                'https://shop.example.com/valentines'
            ),
        ];

        foreach ($valentineChannels as $channel) {
            $manager->persist($channel);
        }

        $manager->persist($draft);

        // Scenario 7: Campaign with specific date range (future)
        $easter = $this->campaignFactory->createWithDateRange(
            name: 'Promo Pâques 2026',
            company: $company1,
            startDate: new \DateTimeImmutable('2026-04-01'),
            endDate: new \DateTimeImmutable('2026-04-07'),
            status: 'draft',
            description: 'Campagne festive Pâques'
        );

        $easterChannels = $this->channelFactory->createMultiple($easter, [
            [
                'name' => 'Instagram Stories',
                'targetUrl' => 'https://shop.example.com/easter',
                'channelType' => 'social_media',
            ],
            [
                'name' => 'SMS Promo',
                'targetUrl' => 'https://shop.example.com/easter',
                'channelType' => 'sms',
            ],
        ]);

        foreach ($easterChannels as $channel) {
            $manager->persist($channel);
        }

        $manager->persist($easter);

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            \App\Tenant\Infrastructure\DataFixtures\TenantFixtures::class,
        ];
    }
}
