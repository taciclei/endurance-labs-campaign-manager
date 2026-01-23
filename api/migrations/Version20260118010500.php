<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration to add 'type' field to channels table for ChannelType Value Object.
 */
final class Version20260118010500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add type field (channel_type custom type) to channels table';
    }

    public function up(Schema $schema): void
    {
        // Add type column to channels table with default 'web' for existing records
        $this->addSql('ALTER TABLE channels ADD type VARCHAR(50) NOT NULL DEFAULT \'web\'');
        $this->addSql('COMMENT ON COLUMN channels.type IS \'(DC2Type:channel_type)\'');
    }

    public function down(Schema $schema): void
    {
        // Remove type column from channels table
        $this->addSql('ALTER TABLE channels DROP type');
    }
}
