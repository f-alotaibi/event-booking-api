<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Request\EventRequest;
use App\Entity\Event;
use App\Entity\User;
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
     */
    public function update(Event $event, EventRequest $request): Event
    {
        \assert(null !== $request->startsAt);

        $event->update(
            $request->title,
            $request->description,
            $request->venue,
            $request->startsAt,
            $request->capacity,
            $this->clock->now(),
        );

        $this->em->flush();

        return $event;
    }
}
