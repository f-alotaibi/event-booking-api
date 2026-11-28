<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * A last line of defence against overbooking: even if code skipped the row lock,
 * MySQL refuses any write that leaves more seats booked than the event has.
 * Doctrine's schema tools don't track CHECK constraints, so this one is hand-written
 * and doctrine:schema:validate ignores it.
 */
final class Version20261128192732 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add CHECK constraints on event and booking seat counts';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE events ADD CONSTRAINT chk_events_capacity CHECK (capacity > 0)');
        $this->addSql('ALTER TABLE events ADD CONSTRAINT chk_events_booked_seats CHECK (booked_seats BETWEEN 0 AND capacity)');
        $this->addSql('ALTER TABLE bookings ADD CONSTRAINT chk_bookings_seats CHECK (seats > 0)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE bookings DROP CHECK chk_bookings_seats');
        $this->addSql('ALTER TABLE events DROP CHECK chk_events_booked_seats');
        $this->addSql('ALTER TABLE events DROP CHECK chk_events_capacity');
    }
}
