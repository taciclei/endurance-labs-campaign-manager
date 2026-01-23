<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\CampaignManagement\Infrastructure\DataFixtures\Factory\CampaignFactory;
use App\CampaignManagement\Infrastructure\DataFixtures\Factory\ChannelFactory;
use App\Analytics\Infrastructure\Sylius\Factory\ClickFactory;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantCompanyFactory as CompanyFactory;
use App\Settings\Infrastructure\Sylius\Factory\SettingsFactory;
use App\Tenant\Infrastructure\DataFixtures\Factory\TenantUserFactory as UserFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Fixtures principales pour le développement Endurance Labs Campaign Manager.
 */
final class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // 1. Créer les Settings globales
        SettingsFactory::createOne([
            'instanceName' => 'Endurance Labs Campaign Manager - Dev',
            'instanceUrl' => 'http://localhost',
            'maintenanceMode' => false,
        ]);

        // 2. Créer des entreprises (réduit pour perf)
        $companies = CompanyFactory::createMany(2);

        // 3. Créer un Super Admin
        UserFactory::new()->asSuperAdmin()->create([
            'email' => 'admin@endurance-labs.fr',
            'firstName' => 'Super',
            'lastName' => 'Admin',
        ]);

        // 4. Créer des utilisateurs clients pour chaque entreprise
        foreach ($companies as $company) {
            UserFactory::new()->asClient()->createMany(
                2,
                ['company' => $company]
            );
        }

        // 5. Créer des campagnes pour chaque entreprise
        foreach ($companies as $company) {
            $campaigns = CampaignFactory::createMany(
                2,
                ['company' => $company]
            );

            // 6. Créer des canaux pour chaque campagne
            foreach ($campaigns as $campaign) {
                $channels = ChannelFactory::createMany(
                    3,
                    ['campaign' => $campaign]
                );

                // 7. Créer des clics pour chaque canal (réduit pour perf)
                foreach ($channels as $channel) {
                    // Clics historiques (réduit)
                    ClickFactory::createMany(
                        15,
                        ['channel' => $channel]
                    );

                    // Quelques clics récents
                    ClickFactory::new()->recent()->createMany(
                        5,
                        ['channel' => $channel]
                    );

                    // Quelques clics populaires
                    ClickFactory::new()->popular()->createMany(
                        3,
                        ['channel' => $channel]
                    );
                }
            }
        }

        // 8. Créer une entreprise de démonstration avec données spécifiques
        $demoCompany = CompanyFactory::createOne([
            'name' => 'Demo Company',
            'email' => 'contact@demo.com',
            'active' => true,
        ]);

        $demoUser = UserFactory::new()->asClient()->create([
            'email' => 'demo@demo.com',
            'firstName' => 'Demo',
            'lastName' => 'User',
            'company' => $demoCompany,
        ]);

        $demoCampaign = CampaignFactory::new()->active()->create([
            'name' => 'Campagne Demo Q1 2024',
            'description' => 'Campagne de démonstration avec données réalistes',
            'company' => $demoCompany,
        ]);

        $demoChannels = [
            ChannelFactory::new()->linkedin()->create([
                'name' => 'LinkedIn - Posts Organiques',
                'campaign' => $demoCampaign,
                'bitlink' => 'bit.ly/demo123',
            ]),
            ChannelFactory::new()->email()->create([
                'name' => 'Email Newsletter Mensuelle',
                'campaign' => $demoCampaign,
                'bitlink' => 'bit.ly/demo456',
            ]),
            ChannelFactory::createOne([
                'name' => 'Twitter - Campagne Ads',
                'campaign' => $demoCampaign,
                'bitlink' => 'bit.ly/demo789',
            ]),
        ];

        foreach ($demoChannels as $channel) {
            // Créer des clics avec pattern réaliste (plus de clics récents)
            ClickFactory::new()->fromFrance()->createMany(
                rand(20, 40),
                ['channel' => $channel]
            );
            ClickFactory::new()->recent()->createMany(
                rand(10, 25),
                ['channel' => $channel]
            );
        }
    }
}
