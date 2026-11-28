<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Request\EventRequest;
use App\Entity\Event;
use App\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

final readonly class EventService
{
    public function __construct(
        private EntityManagerInterface $em,
        private ClockInterface $clock,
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
}
