<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Enum\BookingStatus;
use App\Message\SendBookingConfirmation;
use App\Repository\BookingRepository;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Runs in the worker. If sending fails, Messenger retries (see messenger.yaml)
 * and finally parks the message on the "failed" transport.
 */
#[AsMessageHandler]
final readonly class SendBookingConfirmationHandler
{
    public function __construct(
        private BookingRepository $bookings,
        private MailerInterface $mailer,
    ) {
    }

    public function __invoke(SendBookingConfirmation $message): void
    {
        $booking = $this->bookings->find($message->bookingId);
        // Cancelled before the worker got to it: nothing to confirm any more.
        if (null === $booking || BookingStatus::Confirmed !== $booking->getStatus()) {
            return;
        }

        $event = $booking->getEvent();
        $user = $booking->getUser();

        $this->mailer->send(new Email()
            ->to(new Address($user->getEmail(), $user->getName()))
            ->subject('Booking confirmed: '.$event->getTitle())
            ->text(\sprintf(
                "Hi %s,\n\nYour booking is confirmed.\n\nEvent: %s\nVenue: %s\nStarts: %s\nSeats: %d\n\nSee you there!\n",
                $user->getName(),
                $event->getTitle(),
                $event->getVenue(),
                $event->getStartsAt()->format('Y-m-d H:i'),
                $booking->getSeats(),
            )));
    }
}
