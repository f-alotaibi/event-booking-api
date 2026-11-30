<?php

declare(strict_types=1);

namespace App\Dto\Response;

use App\Entity\Event;

final readonly class EventView
{
    public function __construct(
        public int $id,
        public string $title,
        public ?string $description,
        public string $venue,
        public \DateTimeImmutable $startsAt,
        public int $capacity,
        public int $bookedSeats,
        public int $availableSeats,
        public OrganizerView $organizer,
        /** Set once the organizer has cancelled the event. */
        public ?\DateTimeImmutable $cancelledAt,
    ) {
    }

    public static function fromEntity(Event $event): self
    {
        return new self(
            (int) $event->getId(),
            $event->getTitle(),
            $event->getDescription(),
            $event->getVenue(),
            $event->getStartsAt(),
            $event->getCapacity(),
            $event->getBookedSeats(),
            $event->availableSeats(),
            OrganizerView::fromEntity($event->getOrganizer()),
            $event->getCancelledAt(),
        );
    }
}
