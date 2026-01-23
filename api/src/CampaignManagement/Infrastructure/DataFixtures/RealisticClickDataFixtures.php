<?php

declare(strict_types=1);

namespace App\CampaignManagement\Infrastructure\DataFixtures;

use App\Analytics\Domain\Model\Click;
use App\CampaignManagement\Infrastructure\Doctrine\Repository\ChannelRepository;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Realistic click data fixtures.
 *
 * Generates realistic click patterns for campaign channels:
 * - Geographic distribution (FR, BE, CH, etc.)
 * - Time-based patterns (weekdays vs weekends)
 * - Realistic click volumes
 */
final class RealisticClickDataFixtures extends Fixture implements DependentFixtureInterface
{
    private const COUNTRIES = ['FR', 'BE', 'CH', 'LU', 'CA', 'US', 'GB', 'DE'];

    // Realistic distribution: France dominates, followed by Belgium/Switzerland
    private const COUNTRY_WEIGHTS = [
        'FR' => 50,  // 50% of clicks
        'BE' => 20,  // 20%
        'CH' => 15,  // 15%
        'LU' => 5,   // 5%
        'CA' => 4,   // 4%
        'US' => 3,   // 3%
        'GB' => 2,   // 2%
        'DE' => 1,   // 1%
    ];

    public function __construct(
        private readonly ChannelRepository $channelRepository,
    ) {}

    public function load(ObjectManager $manager): void
    {
        $channels = $this->channelRepository->findAll();

        if (empty($channels)) {
            throw new \RuntimeException('No channels found. Please load RealisticCampaignFixtures first.');
        }

        foreach ($channels as $channel) {
            $campaign = $channel->getCampaign();
            $campaignStatus = $campaign->getStatus();

            // Generate clicks based on campaign status
            match ($campaignStatus) {
                'active' => $this->generateActiveClickPattern($manager, $channel),
                'paused' => $this->generatePausedClickPattern($manager, $channel),
                'completed' => $this->generateCompletedClickPattern($manager, $channel),
                'archived' => $this->generateArchivedClickPattern($manager, $channel),
                'draft' => null, // No clicks for draft campaigns
                default => null,
            };
        }

        $manager->flush();
    }

    private function generateActiveClickPattern(ObjectManager $manager, $channel): void
    {
        // Active campaigns: recent clicks with daily activity
        $daysBack = 30;
        $totalClicks = rand(500, 2000); // High volume for active campaigns

        $this->generateClicksOverPeriod(
            manager: $manager,
            channel: $channel,
            daysBack: $daysBack,
            totalClicks: $totalClicks,
            pattern: 'increasing' // Recent campaigns tend to grow
        );
    }

    private function generatePausedClickPattern(ObjectManager $manager, $channel): void
    {
        // Paused campaigns: clicks stopped recently
        $daysBack = 20;
        $totalClicks = rand(200, 800);

        $this->generateClicksOverPeriod(
            manager: $manager,
            channel: $channel,
            daysBack: $daysBack,
            totalClicks: $totalClicks,
            pattern: 'flat',
            stopAtDays: 7 // Stopped 7 days ago
        );
    }

    private function generateCompletedClickPattern(ObjectManager $manager, $channel): void
    {
        // Completed campaigns: full lifecycle with peak in middle
        $daysBack = 60;
        $totalClicks = rand(1000, 3000); // High volume for successful campaigns

        $this->generateClicksOverPeriod(
            manager: $manager,
            channel: $channel,
            daysBack: $daysBack,
            totalClicks: $totalClicks,
            pattern: 'bell-curve'
        );
    }

    private function generateArchivedClickPattern(ObjectManager $manager, $channel): void
    {
        // Archived campaigns: old data, moderate volume
        $daysBack = 120;
        $totalClicks = rand(500, 1500);

        $this->generateClicksOverPeriod(
            manager: $manager,
            channel: $channel,
            daysBack: $daysBack,
            totalClicks: $totalClicks,
            pattern: 'decreasing'
        );
    }

    private function generateClicksOverPeriod(
        ObjectManager $manager,
        $channel,
        int $daysBack,
        int $totalClicks,
        string $pattern,
        ?int $stopAtDays = null
    ): void {
        $clicksPerDay = $this->distributeClicksByPattern($daysBack, $totalClicks, $pattern);

        for ($day = $daysBack; $day >= 1; $day--) {
            // Stop generating clicks if specified
            if ($stopAtDays !== null && $day < $stopAtDays) {
                continue;
            }

            $date = new \DateTimeImmutable("-{$day} days");
            $dayClicks = $clicksPerDay[$day] ?? 0;

            if ($dayClicks === 0) {
                continue;
            }

            // Distribute clicks across countries for this day
            $clicksByCountry = $this->distributeClicksByCountry($dayClicks);

            foreach ($clicksByCountry as $country => $count) {
                if ($count === 0) {
                    continue;
                }

                $click = new Click();
                $click->setChannel($channel);
                $click->setClickedAt($date);
                $click->setCount($count);
                $click->setCountry($country);

                $manager->persist($click);
            }
        }
    }

    /**
     * @return array<int, int> Map of day => click count
     */
    private function distributeClicksByPattern(int $days, int $totalClicks, string $pattern): array
    {
        $distribution = [];

        for ($day = 1; $day <= $days; $day++) {
            $weight = match ($pattern) {
                'increasing' => $day / $days, // Linear increase
                'decreasing' => ($days - $day + 1) / $days, // Linear decrease
                'bell-curve' => $this->bellCurveWeight($day, $days), // Peak in middle
                'flat' => 1.0, // Constant
                default => 1.0,
            };

            $distribution[$day] = (int) round($weight * ($totalClicks / $days) * 2);
        }

        // Normalize to match total
        $currentTotal = array_sum($distribution);
        if ($currentTotal > 0) {
            $factor = $totalClicks / $currentTotal;
            foreach ($distribution as $day => $count) {
                $distribution[$day] = (int) round($count * $factor);
            }
        }

        return $distribution;
    }

    private function bellCurveWeight(int $day, int $totalDays): float
    {
        $middle = $totalDays / 2;
        $stdDev = $totalDays / 6; // 99.7% within 3 std devs
        $exponent = -pow(($day - $middle), 2) / (2 * pow($stdDev, 2));

        return exp($exponent);
    }

    /**
     * @return array<string, int> Map of country => click count
     */
    private function distributeClicksByCountry(int $totalClicks): array
    {
        $distribution = [];
        $remainingClicks = $totalClicks;

        foreach (self::COUNTRY_WEIGHTS as $country => $weight) {
            $clicks = (int) round(($weight / 100) * $totalClicks);
            $distribution[$country] = $clicks;
            $remainingClicks -= $clicks;
        }

        // Add remaining clicks to top country
        if ($remainingClicks > 0) {
            $distribution['FR'] += $remainingClicks;
        }

        return $distribution;
    }

    public function getDependencies(): array
    {
        return [
            RealisticCampaignFixtures::class,
        ];
    }
}
