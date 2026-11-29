<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Event;
use App\Entity\User;
use App\Message\SendBookingConfirmation;
use App\MessageHandler\SendBookingConfirmationHandler;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

/**
 * In tests the async transport is in-memory (messenger.yaml), so a booking request
 * only queues the message; these tests check what was queued, then run the handler
 * themselves, as the worker would.
 */
final class BookingConfirmationTest extends ApiTestCase
{
    private Event $event;
    private User $bob;

    protected function setUp(): void
    {
        parent::setUp();
        $organizer = $this->createUser('olga@example.com', [User::ROLE_ORGANIZER]);
        $this->event = $this->createEvent($organizer, 'Symfony meetup', capacity: 2);
        $this->bob = $this->createUser('bob@example.com');
    }

    public function testABookingQueuesItsConfirmation(): void
    {
        $booking = $this->book(2);

        $this->assertStatus(201);
        $queued = $this->queuedMessages();
        self::assertCount(1, $queued);
        self::assertInstanceOf(SendBookingConfirmation::class, $queued[0]);
        self::assertSame($booking['id'], $queued[0]->bookingId);
    }

    public function testARefusedBookingQueuesNothing(): void
    {
        $this->book(3);

        $this->assertStatus(409);
        self::assertSame([], $this->queuedMessages());
    }

    public function testTheHandlerEmailsTheBooker(): void
    {
        $booking = $this->book(2);

        $this->handle(new SendBookingConfirmation($booking['id']));

        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertNotNull($email);
        self::assertEmailAddressContains($email, 'To', 'bob@example.com');
        self::assertEmailAddressContains($email, 'From', 'no-reply@event-booking.local');
        self::assertEmailHeaderSame($email, 'Subject', 'Booking confirmed: Symfony meetup');
        self::assertEmailTextBodyContains($email, 'Seats: 2');
    }

    public function testNoEmailForABookingCancelledBeforeTheWorkerRan(): void
    {
        $booking = $this->book(1);
        $this->request('POST', '/api/bookings/'.$booking['id'].'/cancel', as: $this->bob);

        $this->handle(new SendBookingConfirmation($booking['id']));

        self::assertEmailCount(0);
    }

    /**
     * @return array<mixed>
     */
    private function book(int $seats): array
    {
        return $this->request('POST', '/api/events/'.$this->event->getId().'/bookings', ['seats' => $seats], as: $this->bob);
    }

    /**
     * @return list<object>
     */
    private function queuedMessages(): array
    {
        $transport = static::getContainer()->get('messenger.transport.async');
        \assert($transport instanceof InMemoryTransport);

        return array_values(array_map(static fn ($envelope): object => $envelope->getMessage(), $transport->getSent()));
    }

    private function handle(SendBookingConfirmation $message): void
    {
        static::getContainer()->get(SendBookingConfirmationHandler::class)($message);
    }
}
