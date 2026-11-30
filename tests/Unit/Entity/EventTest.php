<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Event;
use App\Entity\User;
use App\Exception\BookingRuleViolation;
use PHPUnit\Framework\TestCase;

final class EventTest extends TestCase
{
    public function testSeatsCanBeReservedUpToCapacity(): void
    {
        $event = $this->event(capacity: 5);

        $event->reserveSeats(3);
        $event->reserveSeats(2);

        self::assertSame(5, $event->getBookedSeats());
        self::assertSame(0, $event->availableSeats());
    }

    public function testReservingMoreThanAvailableThrowsAndChangesNothing(): void
    {
        $event = $this->event(capacity: 5);
        $event->reserveSeats(4);

        try {
            $event->reserveSeats(2);
            self::fail('Expected BookingRuleViolation.');
        } catch (BookingRuleViolation $e) {
            self::assertSame('Not enough seats available: requested 2, only 1 left.', $e->getMessage());
        }

        self::assertSame(4, $event->getBookedSeats());
    }

    public function testReleasingSeatsFreesThem(): void
    {
        $event = $this->event(capacity: 5);
        $event->reserveSeats(5);

        $event->releaseSeats(2);

        self::assertSame(3, $event->getBookedSeats());
        self::assertSame(2, $event->availableSeats());
    }

    public function testReleasingMoreThanBookedIsABug(): void
    {
        $event = $this->event(capacity: 5);
        $event->reserveSeats(1);

        $this->expectException(\LogicException::class);
        $event->releaseSeats(2);
    }

    public function testCapacityCannotDropBelowBookedSeats(): void
    {
        $event = $this->event(capacity: 10);
        $event->reserveSeats(4);

        $this->expectException(BookingRuleViolation::class);
        $event->update('Meetup', null, 'Riyadh', new \DateTimeImmutable('+1 month'), 3, new \DateTimeImmutable());
    }

    public function testCapacityCanDropToExactlyTheBookedSeats(): void
    {
        $event = $this->event(capacity: 10);
        $event->reserveSeats(4);

        $event->update('Meetup', null, 'Riyadh', new \DateTimeImmutable('+1 month'), 4, new \DateTimeImmutable());

        self::assertSame(0, $event->availableSeats());
    }

    public function testCapacityMustBePositive(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->event(capacity: 0);
    }

    public function testCancellingMarksTheEvent(): void
    {
        $event = $this->event(capacity: 5);
        $now = new \DateTimeImmutable();

        $event->cancel($now);

        self::assertTrue($event->isCancelled());
        self::assertSame($now, $event->getCancelledAt());
    }

    public function testAnEventCannotBeCancelledTwice(): void
    {
        $event = $this->event(capacity: 5);
        $event->cancel(new \DateTimeImmutable());

        $this->expectExceptionMessage('This event is already cancelled.');
        $event->cancel(new \DateTimeImmutable());
    }

    public function testAStartedEventCannotBeCancelled(): void
    {
        $event = $this->event(capacity: 5);

        $this->expectExceptionMessage('This event has already started.');
        $event->cancel(new \DateTimeImmutable('+2 months'));
    }

    public function testACancelledEventCannotBeEdited(): void
    {
        $event = $this->event(capacity: 5);
        $event->cancel(new \DateTimeImmutable());

        $this->expectExceptionMessage('This event is cancelled.');
        $event->update('Meetup', null, 'Riyadh', new \DateTimeImmutable('+1 month'), 5, new \DateTimeImmutable());
    }

    private function event(int $capacity): Event
    {
        $organizer = new User('olga@example.com', 'Olga', new \DateTimeImmutable());

        return new Event($organizer, 'Meetup', null, 'Riyadh', new \DateTimeImmutable('+1 month'), $capacity, new \DateTimeImmutable());
    }
}
