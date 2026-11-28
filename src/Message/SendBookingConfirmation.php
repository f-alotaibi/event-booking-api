<?php

declare(strict_types=1);

namespace App\Message;

/**
 * Asks the worker to email a booking confirmation. Carries only the id: the handler
 * loads the booking when it runs, so it never acts on stale data.
 */
final readonly class SendBookingConfirmation
{
    public function __construct(public int $bookingId)
    {
    }
}
