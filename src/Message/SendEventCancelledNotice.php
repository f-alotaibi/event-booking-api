<?php

declare(strict_types=1);

namespace App\Message;

/**
 * Asks the worker to tell an attendee that the event they booked was cancelled.
 * Carries the (now cancelled) booking's id, like SendBookingConfirmation.
 */
final readonly class SendEventCancelledNotice
{
    public function __construct(public int $bookingId)
    {
    }
}
