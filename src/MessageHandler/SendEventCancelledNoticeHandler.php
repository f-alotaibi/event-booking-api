<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\SendEventCancelledNotice;
use App\Repository\BookingRepository;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

#[AsMessageHandler]
final readonly class SendEventCancelledNoticeHandler
{
    public function __construct(
        private BookingRepository $bookings,
        private MailerInterface $mailer,
    ) {
    }

    public function __invoke(SendEventCancelledNotice $message): void
    {
        $booking = $this->bookings->find($message->bookingId);
        if (null === $booking) {
            return;
        }

        $event = $booking->getEvent();
        $user = $booking->getUser();

        $this->mailer->send(new Email()
            ->to(new Address($user->getEmail(), $user->getName()))
            ->subject('Event cancelled: '.$event->getTitle())
            ->text(\sprintf(
                "Hi %s,\n\nUnfortunately the organizer has cancelled this event, so your booking of %d seat(s) is cancelled too.\n\nEvent: %s\nVenue: %s\nWas to start: %s\n",
                $user->getName(),
                $booking->getSeats(),
                $event->getTitle(),
                $event->getVenue(),
                $event->getStartsAt()->format('Y-m-d H:i'),
            )));
    }
}
