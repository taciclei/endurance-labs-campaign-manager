<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration for Campaign status field to use CampaignStatus Value Object.
 *
 * Changes status column to use campaign_status custom Doctrine type.
 */
final class Version20260118011000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Update campaigns.status to use campaign_status Doctrine custom type for CampaignStatus Value Object';
    }

    public function up(Schema $schema): void
    {
        // Add comment to mark column as using custom Doctrine type
        // The column is already VARCHAR(50), so we just need to add the type comment
        $this->addSql('COMMENT ON COLUMN campaigns.status IS \'(DC2Type:campaign_status)\'');
    }

    public function down(Schema $schema): void
    {
        // Remove the custom type comment
        $this->addSql('COMMENT ON COLUMN campaigns.status IS NULL');
    }
}
