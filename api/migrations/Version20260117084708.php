<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260117084708 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add DDD entity columns and update constraints for Sylius integration';
    }

    public function up(Schema $schema): void
    {
        // Add missing columns to companies table from DDD Company entity
        $this->addSql('ALTER TABLE companies ADD city VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE companies ADD postal_code VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE companies ADD country VARCHAR(2) DEFAULT NULL');

        // Update clicks foreign key to use CASCADE delete (Analytics context requirement)
        $this->addSql('ALTER TABLE clicks DROP CONSTRAINT fk_20da190172f5a1aa');
        $this->addSql('ALTER TABLE clicks ADD CONSTRAINT FK_20DA190172F5A1AA FOREIGN KEY (channel_id) REFERENCES channels (id) ON DELETE CASCADE NOT DEFERRABLE');

        // Rename indexes for better naming convention
        $this->addSql('ALTER INDEX idx_20da1901dd3ca9e3 RENAME TO idx_clicked_at');
        $this->addSql('ALTER INDEX idx_20da19015373c966 RENAME TO idx_country');
    }

    public function down(Schema $schema): void
    {
        // Revert index renames
        $this->addSql('ALTER INDEX idx_clicked_at RENAME TO idx_20da1901dd3ca9e3');
        $this->addSql('ALTER INDEX idx_country RENAME TO idx_20da19015373c966');

        // Revert clicks foreign key constraint
        $this->addSql('ALTER TABLE clicks DROP CONSTRAINT FK_20DA190172F5A1AA');
        $this->addSql('ALTER TABLE clicks ADD CONSTRAINT fk_20da190172f5a1aa FOREIGN KEY (channel_id) REFERENCES channels (id) NOT DEFERRABLE');

        // Remove DDD Company columns
        $this->addSql('ALTER TABLE companies DROP country');
        $this->addSql('ALTER TABLE companies DROP postal_code');
        $this->addSql('ALTER TABLE companies DROP city');
    }
}
