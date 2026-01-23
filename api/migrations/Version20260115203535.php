<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260115203535 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SEQUENCE campaigns_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE channels_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE clicks_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE companies_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE settings_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE users_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE TABLE campaigns (id INT NOT NULL, name VARCHAR(255) NOT NULL, description TEXT DEFAULT NULL, status VARCHAR(50) NOT NULL, start_date DATE DEFAULT NULL, end_date DATE DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, company_id INT NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_E3737470979B1AD6 ON campaigns (company_id)');
        $this->addSql('CREATE TABLE channels (id INT NOT NULL, name VARCHAR(255) NOT NULL, target_url TEXT NOT NULL, bitlink VARCHAR(255) DEFAULT NULL, description TEXT DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, campaign_id INT NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_F314E2B6F639F774 ON channels (campaign_id)');
        $this->addSql('CREATE TABLE clicks (id INT NOT NULL, clicked_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, country VARCHAR(10) DEFAULT NULL, count INT NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, channel_id INT NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_20DA190172F5A1AA ON clicks (channel_id)');
        $this->addSql('CREATE INDEX IDX_20DA1901DD3CA9E3 ON clicks (clicked_at)');
        $this->addSql('CREATE INDEX IDX_20DA19015373C966 ON clicks (country)');
        $this->addSql('CREATE TABLE companies (id INT NOT NULL, name VARCHAR(255) NOT NULL, email VARCHAR(255) DEFAULT NULL, phone VARCHAR(50) DEFAULT NULL, address TEXT DEFAULT NULL, active BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE settings (id INT NOT NULL, instance_name VARCHAR(255) NOT NULL, instance_url VARCHAR(255) DEFAULT NULL, instance_logo VARCHAR(255) DEFAULT NULL, bitly_api_key TEXT DEFAULT NULL, brevo_api_key TEXT DEFAULT NULL, maintenance_mode BOOLEAN NOT NULL, maintenance_message TEXT DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE users (id INT NOT NULL, email VARCHAR(255) NOT NULL, first_name VARCHAR(255) NOT NULL, last_name VARCHAR(255) NOT NULL, roles JSON NOT NULL, active BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, company_id INT DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1483A5E9E7927C74 ON users (email)');
        $this->addSql('CREATE INDEX IDX_1483A5E9979B1AD6 ON users (company_id)');
        $this->addSql('ALTER TABLE campaigns ADD CONSTRAINT FK_E3737470979B1AD6 FOREIGN KEY (company_id) REFERENCES companies (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE channels ADD CONSTRAINT FK_F314E2B6F639F774 FOREIGN KEY (campaign_id) REFERENCES campaigns (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE clicks ADD CONSTRAINT FK_20DA190172F5A1AA FOREIGN KEY (channel_id) REFERENCES channels (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE users ADD CONSTRAINT FK_1483A5E9979B1AD6 FOREIGN KEY (company_id) REFERENCES companies (id) NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP SEQUENCE campaigns_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE channels_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE clicks_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE companies_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE settings_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE users_id_seq CASCADE');
        $this->addSql('ALTER TABLE campaigns DROP CONSTRAINT FK_E3737470979B1AD6');
        $this->addSql('ALTER TABLE channels DROP CONSTRAINT FK_F314E2B6F639F774');
        $this->addSql('ALTER TABLE clicks DROP CONSTRAINT FK_20DA190172F5A1AA');
        $this->addSql('ALTER TABLE users DROP CONSTRAINT FK_1483A5E9979B1AD6');
        $this->addSql('DROP TABLE campaigns');
        $this->addSql('DROP TABLE channels');
        $this->addSql('DROP TABLE clicks');
        $this->addSql('DROP TABLE companies');
        $this->addSql('DROP TABLE settings');
        $this->addSql('DROP TABLE users');
    }
}
