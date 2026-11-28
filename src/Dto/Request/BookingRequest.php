<?php

declare(strict_types=1);

namespace App\Dto\Request;

use App\Entity\Booking;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Body of POST /api/events/{id}/bookings. This checks one request on its own;
 * the running total across a user's bookings is checked by BookingService.
 */
final readonly class BookingRequest
{
    public function __construct(
        #[Assert\Range(min: 1, max: Booking::MAX_SEATS_PER_USER_PER_EVENT)]
        public int $seats = 1,
    ) {
    }
}
