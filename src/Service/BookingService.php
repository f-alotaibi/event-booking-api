<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Booking;
use App\Entity\Event;
use App\Entity\User;
use App\Exception\BookingRuleViolation;
use App\Message\SendBookingConfirmation;
use App\Repository\BookingRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * The booking rules. Each operation runs in one transaction, so its checks and
 * writes commit together or not at all.
 *
 * Both operations first lock the event row (SELECT ... FOR UPDATE). Requests for the
 * same event then run one after another: the next one waits for the lock and re-reads
 * the seat counts the previous one committed. Without it, two requests could both see
 * the last seat free, and the event would be overbooked or the requests would deadlock.
 * Always locking the event first, never a booking first, keeps the lock order the same
 * everywhere, so the locks themselves can't deadlock.
 */
final readonly class BookingService
{
    public function __construct(
        private EntityManagerInterface $em,
        private BookingRepository $bookings,
        private ClockInterface $clock,
        private MessageBusInterface $bus,
    ) {
    }

    /**
     * @throws BookingRuleViolation when the event has started, the user would exceed
     *                              the per-event limit, or not enough seats are left
     */
    public function book(Event $event, User $user, int $seats): Booking
    {
        // Checked before taking the lock: who organizes an event never changes.
        if ($event->isOrganizedBy($user)) {
            throw new BookingRuleViolation('Organizers can\'t book their own events.');
        }

        $booking = $this->em->wrapInTransaction(function () use ($event, $user, $seats): Booking {
            $this->em->refresh($event, LockMode::PESSIMISTIC_WRITE);

            $now = $this->clock->now();
            if ($event->isCancelled()) {
                throw new BookingRuleViolation('This event is cancelled.');
            }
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

        // Queued only after the commit, so the worker never emails about a booking
        // that was rolled back. The request doesn't wait for the email to be sent.
        $this->bus->dispatch(new SendBookingConfirmation((int) $booking->getId()));

        return $booking;
    }

    /**
     * @throws BookingRuleViolation when the event has started or the booking is already cancelled
     */
    public function cancel(Booking $booking): Booking
    {
        return $this->em->wrapInTransaction(function () use ($booking): Booking {
            $event = $booking->getEvent();
            $this->em->refresh($event, LockMode::PESSIMISTIC_WRITE);
            // Re-read under the lock: a parallel cancel may have just cancelled it.
            $this->em->refresh($booking);

            $now = $this->clock->now();
            if ($event->hasStarted($now)) {
                throw new BookingRuleViolation('This event has already started.');
            }

            $booking->cancel($now);
            $event->releaseSeats($booking->getSeats());

            return $booking;
        });
    }
}
