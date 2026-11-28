<?php

declare(strict_types=1);

namespace App\Dto\Response;

use App\Entity\Booking;

final readonly class BookingView
{
    public function __construct(
        public int $id,
        public BookingEventView $event,
        public int $seats,
        /** "confirmed" or "cancelled" */
        public string $status,
        public \DateTimeImmutable $createdAt,
        public ?\DateTimeImmutable $cancelledAt,
    ) {
    }

    public static function fromEntity(Booking $booking): self
    {
        return new self(
            (int) $booking->getId(),
            BookingEventView::fromEntity($booking->getEvent()),
            $booking->getSeats(),
            $booking->getStatus()->value,
            $booking->getCreatedAt(),
            $booking->getCancelledAt(),
        );
    }
}
