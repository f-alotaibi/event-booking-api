<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Events: created by organizers, each with a fixed number of seats.
 */
final class Version20261128144027 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the events table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE events (
                id INT AUTO_INCREMENT NOT NULL,
                title VARCHAR(200) NOT NULL,
                description LONGTEXT DEFAULT NULL,
                venue VARCHAR(200) NOT NULL,
                starts_at DATETIME NOT NULL,
                capacity INT NOT NULL,
                booked_seats INT NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                organizer_id INT NOT NULL,
                INDEX idx_events_starts_at (starts_at),
                INDEX IDX_5387574A876C4DDA (organizer_id),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
                events
            ADD
                CONSTRAINT FK_5387574A876C4DDA FOREIGN KEY (organizer_id) REFERENCES users (id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE events DROP FOREIGN KEY FK_5387574A876C4DDA');
        $this->addSql('DROP TABLE events');
    }
}
