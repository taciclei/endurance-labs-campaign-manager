<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Workaround for ChannelType denormalization issue:
 * Store type as plain string instead of custom Doctrine type to avoid
 * API Platform/Doctrine reflection creating uninitialized Value Objects.
 *
 * Conversion happens in getter/setter only.
 */
final class Version20260118050500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rename channels.type to type_value and change from custom channel_type to string';
    }

    public function up(Schema $schema): void
    {
        // Rename column and change type from 'channel_type' to VARCHAR
        $this->addSql('ALTER TABLE channels RENAME COLUMN type TO type_value');
        $this->addSql('ALTER TABLE channels ALTER COLUMN type_value TYPE VARCHAR(50)');
    }

    public function down(Schema $schema): void
    {
        // Revert: rename back and restore custom type
        $this->addSql('ALTER TABLE channels ALTER COLUMN type_value TYPE channel_type USING type_value::channel_type');
        $this->addSql('ALTER TABLE channels RENAME COLUMN type_value TO type');
    }
}
