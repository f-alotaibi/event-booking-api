<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Bookings: a user's seats for an event; cancelled ones are kept for history.
 */
final class Version20261128154502 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the bookings table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE bookings (
                id INT AUTO_INCREMENT NOT NULL,
                seats SMALLINT NOT NULL,
                status VARCHAR(20) NOT NULL,
                created_at DATETIME NOT NULL,
                cancelled_at DATETIME DEFAULT NULL,
                event_id INT NOT NULL,
                user_id INT NOT NULL,
                INDEX idx_bookings_event_user_status (event_id, user_id, status),
                INDEX idx_bookings_user_created (user_id, created_at),
                INDEX IDX_7A853C3571F7E88B (event_id),
                INDEX IDX_7A853C35A76ED395 (user_id),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
                bookings
            ADD
                CONSTRAINT FK_7A853C3571F7E88B FOREIGN KEY (event_id) REFERENCES events (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
                bookings
            ADD
                CONSTRAINT FK_7A853C35A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE bookings DROP FOREIGN KEY FK_7A853C3571F7E88B');
        $this->addSql('ALTER TABLE bookings DROP FOREIGN KEY FK_7A853C35A76ED395');
        $this->addSql('DROP TABLE bookings');
    }
}
