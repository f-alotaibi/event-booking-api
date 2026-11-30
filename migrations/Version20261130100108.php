<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Events can be cancelled by their organizer; NULL means the event is on.
 */
final class Version20261130100108 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add events.cancelled_at';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE events ADD cancelled_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE events DROP cancelled_at');
    }
}
