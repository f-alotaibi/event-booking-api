<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Booking;
use App\Entity\Event;
use App\Entity\User;
use App\Enum\BookingStatus;
use App\Exception\BookingRuleViolation;
use PHPUnit\Framework\TestCase;

final class BookingTest extends TestCase
{
    public function testANewBookingIsConfirmed(): void
    {
        $booking = $this->booking();

        self::assertSame(BookingStatus::Confirmed, $booking->getStatus());
        self::assertNull($booking->getCancelledAt());
    }

    public function testCancelRecordsWhen(): void
    {
        $booking = $this->booking();
        $now = new \DateTimeImmutable('2026-12-01 10:00');

        $booking->cancel($now);

        self::assertSame(BookingStatus::Cancelled, $booking->getStatus());
        self::assertSame($now, $booking->getCancelledAt());
    }

    public function testABookingCannotBeCancelledTwice(): void
    {
        $booking = $this->booking();
        $booking->cancel(new \DateTimeImmutable());

        $this->expectException(BookingRuleViolation::class);
        $booking->cancel(new \DateTimeImmutable());
    }

    public function testABookingNeedsAtLeastOneSeat(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->booking(seats: 0);
    }

    private function booking(int $seats = 2): Booking
    {
        $now = new \DateTimeImmutable();
        $organizer = new User('olga@example.com', 'Olga', $now);
        $event = new Event($organizer, 'Meetup', null, 'Riyadh', $now->modify('+1 month'), 50, $now);

        return new Booking($event, new User('bob@example.com', 'Bob', $now), $seats, $now);
    }
}
