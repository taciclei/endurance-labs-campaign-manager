<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260117214949 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Fix timestamp columns: make updated_at nullable and add timestamps to sync_logs';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE campaigns ALTER updated_at DROP NOT NULL');
        $this->addSql('ALTER TABLE channels ALTER updated_at DROP NOT NULL');
        $this->addSql('ALTER TABLE clicks ALTER updated_at DROP NOT NULL');
        $this->addSql('ALTER TABLE companies ALTER updated_at DROP NOT NULL');
        $this->addSql('ALTER TABLE sync_logs ADD created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL');
        $this->addSql('ALTER TABLE sync_logs ADD updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('ALTER TABLE users ALTER updated_at DROP NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE campaigns ALTER updated_at SET NOT NULL');
        $this->addSql('ALTER TABLE channels ALTER updated_at SET NOT NULL');
        $this->addSql('ALTER TABLE clicks ALTER updated_at SET NOT NULL');
        $this->addSql('ALTER TABLE companies ALTER updated_at SET NOT NULL');
        $this->addSql('ALTER TABLE sync_logs DROP created_at');
        $this->addSql('ALTER TABLE sync_logs DROP updated_at');
        $this->addSql('ALTER TABLE users ALTER updated_at SET NOT NULL');
    }
}
