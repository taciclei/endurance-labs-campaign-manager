<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260116180131 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create sync_logs table for tracking Bitly synchronization history';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SEQUENCE sync_logs_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE TABLE sync_logs (id INT NOT NULL, type VARCHAR(20) NOT NULL, status VARCHAR(20) NOT NULL, days INT NOT NULL, channels_synced INT NOT NULL, channels_errors INT NOT NULL, clicks_inserted INT NOT NULL, clicks_updated INT NOT NULL, details JSON DEFAULT NULL, error_message TEXT DEFAULT NULL, started_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, completed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, campaign_id INT DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_A2596A13F639F774 ON sync_logs (campaign_id)');
        $this->addSql('CREATE INDEX IDX_A2596A13D46F4E3 ON sync_logs (started_at)');
        $this->addSql('CREATE INDEX IDX_A2596A137B00651C ON sync_logs (status)');
        $this->addSql('ALTER TABLE sync_logs ADD CONSTRAINT FK_A2596A13F639F774 FOREIGN KEY (campaign_id) REFERENCES campaigns (id) ON DELETE SET NULL NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP SEQUENCE sync_logs_id_seq CASCADE');
        $this->addSql('ALTER TABLE sync_logs DROP CONSTRAINT FK_A2596A13F639F774');
        $this->addSql('DROP TABLE sync_logs');
    }
}
