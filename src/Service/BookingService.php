<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Booking;
use App\Entity\Event;
use App\Entity\User;
use App\Exception\BookingRuleViolation;
use App\Repository\BookingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * The booking rules. Each operation runs in one transaction, so its checks and
 * writes commit together or not at all.
 */
final readonly class BookingService
{
    public function __construct(
        private EntityManagerInterface $em,
        private BookingRepository $bookings,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws BookingRuleViolation when the event has started, the user would exceed
     *                              the per-event limit, or not enough seats are left
     */
    public function book(Event $event, User $user, int $seats): Booking
    {
        return $this->em->wrapInTransaction(function () use ($event, $user, $seats): Booking {
            $now = $this->clock->now();
            if ($event->hasStarted($now)) {
                throw new BookingRuleViolation('This event has already started.');
            }

            $alreadyBooked = $this->bookings->countConfirmedSeats($event, $user);
            if ($alreadyBooked + $seats > Booking::MAX_SEATS_PER_USER_PER_EVENT) {
                throw new BookingRuleViolation(\sprintf('A user may book at most %d seats per event (already booked %d, requested %d).', Booking::MAX_SEATS_PER_USER_PER_EVENT, $alreadyBooked, $seats));
            }

            $event->reserveSeats($seats);

            $booking = new Booking($event, $user, $seats, $now);
            $this->em->persist($booking);

            return $booking;
        });
    }

    /**
     * @throws BookingRuleViolation when the event has started or the booking is already cancelled
     */
    public function cancel(Booking $booking): Booking
    {
        return $this->em->wrapInTransaction(function () use ($booking): Booking {
            $now = $this->clock->now();
            if ($booking->getEvent()->hasStarted($now)) {
                throw new BookingRuleViolation('This event has already started.');
            }

            $booking->cancel($now);
            $booking->getEvent()->releaseSeats($booking->getSeats());

            return $booking;
        });
    }
}
