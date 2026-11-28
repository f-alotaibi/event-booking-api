<?php

declare(strict_types=1);

namespace App\Dto\Response;

use App\Entity\Event;

/**
 * The event as shown inside a booking: enough to recognise it, without seat counts.
 */
final readonly class BookingEventView
{
    public function __construct(
        public int $id,
        public string $title,
        public string $venue,
        public \DateTimeImmutable $startsAt,
    ) {
    }

    public static function fromEntity(Event $event): self
    {
        return new self((int) $event->getId(), $event->getTitle(), $event->getVenue(), $event->getStartsAt());
    }
}
