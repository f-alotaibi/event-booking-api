<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Request\EventRequest;
use App\Entity\Event;
use App\Entity\User;
use App\Exception\BookingRuleViolation;
use App\Message\SendEventCancelledNotice;
use App\Repository\BookingRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class EventService
{
    public function __construct(
        private EntityManagerInterface $em,
        private ClockInterface $clock,
        private BookingRepository $bookings,
        private MessageBusInterface $bus,
    ) {
    }

    /**
     * $request must have passed validation (startsAt is then never null).
     */
    public function create(User $organizer, EventRequest $request): Event
    {
        \assert(null !== $request->startsAt);

        $event = new Event(
            $organizer,
            $request->title,
            $request->description,
            $request->venue,
            $request->startsAt,
            $request->capacity,
            $this->clock->now(),
        );

        $this->em->persist($event);
        $this->em->flush();

        return $event;
    }

    /**
     * $request must have passed validation (startsAt is then never null).
     *
     * Locks the event row like BookingService does, so the new capacity is checked
     * against the booked seats as they are now, not as they were when the event loaded.
     */
    public function update(Event $event, EventRequest $request): Event
    {
        \assert(null !== $request->startsAt);

        return $this->em->wrapInTransaction(function () use ($event, $request): Event {
            $this->em->refresh($event, LockMode::PESSIMISTIC_WRITE);

            $event->update(
                $request->title,
                $request->description,
                $request->venue,
                $request->startsAt,
                $request->capacity,
                $this->clock->now(),
            );

            return $event;
        });
    }

    /**
     * Calls the event off: cancels every confirmed booking and frees its seats, all in
     * one transaction under the same row lock as booking, so no booking slips in
     * meanwhile. Each attendee is then emailed, after the commit.
     *
     * @throws BookingRuleViolation when the event is already cancelled or has started
     */
    public function cancel(Event $event): Event
    {
        $cancelled = $this->em->wrapInTransaction(function () use ($event): array {
            $this->em->refresh($event, LockMode::PESSIMISTIC_WRITE);

            $now = $this->clock->now();
            $event->cancel($now);

            $bookings = $this->bookings->findConfirmedForEvent($event);
            foreach ($bookings as $booking) {
                $booking->cancel($now);
                $event->releaseSeats($booking->getSeats());
            }

            return $bookings;
        });

        foreach ($cancelled as $booking) {
            $this->bus->dispatch(new SendEventCancelledNotice((int) $booking->getId()));
        }

        return $event;
    }
}
