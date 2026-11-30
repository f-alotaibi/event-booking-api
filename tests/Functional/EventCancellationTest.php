<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Event;
use App\Entity\User;
use App\Message\SendEventCancelledNotice;
use App\MessageHandler\SendEventCancelledNoticeHandler;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

final class EventCancellationTest extends ApiTestCase
{
    private User $organizer;
    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $this->organizer = $this->createUser('olga@example.com', [User::ROLE_ORGANIZER]);
        $this->event = $this->createEvent($this->organizer, 'Symfony meetup', capacity: 10);
    }

    public function testCancellingCancelsEveryBookingAndFreesTheSeats(): void
    {
        $bob = $this->createUser('bob@example.com');
        $ann = $this->createUser('ann@example.com');
        $this->book(2, $bob);
        $this->book(3, $ann);
        $alreadyCancelled = $this->book(1, $ann);
        $this->request('POST', '/api/bookings/'.$alreadyCancelled['id'].'/cancel', as: $ann);

        $body = $this->request('POST', $this->url('/cancel'), as: $this->organizer);

        $this->assertStatus(200);
        self::assertNotNull($body['cancelledAt']);
        self::assertSame(0, $body['bookedSeats']);
        self::assertSame(['cancelled'], array_column($this->request('GET', '/api/bookings', as: $bob), 'status'));
        self::assertSame(['cancelled', 'cancelled'], array_column($this->request('GET', '/api/bookings', as: $ann), 'status'));
    }

    public function testEachConfirmedBookingGetsANotice(): void
    {
        $bob = $this->book(2, $this->createUser('bob@example.com'));
        $ann = $this->book(1, $this->createUser('ann@example.com'));

        $this->request('POST', $this->url('/cancel'), as: $this->organizer);

        $transport = static::getContainer()->get('messenger.transport.async');
        \assert($transport instanceof InMemoryTransport);
        $notices = array_values(array_filter(
            array_map(static fn ($envelope): object => $envelope->getMessage(), $transport->getSent()),
            static fn (object $message): bool => $message instanceof SendEventCancelledNotice,
        ));
        self::assertEqualsCanonicalizing([$bob['id'], $ann['id']], array_column($notices, 'bookingId'));
    }

    public function testTheNoticeEmailsTheAttendee(): void
    {
        $booking = $this->book(2, $this->createUser('bob@example.com'));
        $this->request('POST', $this->url('/cancel'), as: $this->organizer);

        static::getContainer()->get(SendEventCancelledNoticeHandler::class)(new SendEventCancelledNotice($booking['id']));

        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertNotNull($email);
        self::assertEmailAddressContains($email, 'To', 'bob@example.com');
        self::assertEmailHeaderSame($email, 'Subject', 'Event cancelled: Symfony meetup');
    }

    public function testACancelledEventCannotBeBookedEditedOrCancelledAgain(): void
    {
        $this->request('POST', $this->url('/cancel'), as: $this->organizer);

        $this->book(1, $this->createUser('bob@example.com'));
        self::assertSame('This event is cancelled.', $this->assertError(409)['message']);

        $this->request('PUT', $this->url(), [
            'title' => 'Back on', 'venue' => 'Riyadh', 'capacity' => 10,
            'startsAt' => new \DateTimeImmutable('+1 month')->format(\DATE_ATOM),
        ], as: $this->organizer);
        self::assertSame('This event is cancelled.', $this->assertError(409)['message']);

        $this->request('POST', $this->url('/cancel'), as: $this->organizer);
        self::assertSame('This event is already cancelled.', $this->assertError(409)['message']);
    }

    public function testItStaysVisible(): void
    {
        $this->request('POST', $this->url('/cancel'), as: $this->organizer);

        $body = $this->request('GET', $this->url());

        $this->assertStatus(200);
        self::assertNotNull($body['cancelledAt']);
    }

    public function testOnlyTheOrganizerCanCancel(): void
    {
        $this->request('POST', $this->url('/cancel'), as: $this->createUser('omar@example.com', [User::ROLE_ORGANIZER]));
        $this->assertError(403);

        $this->request('POST', $this->url('/cancel'), as: $this->createUser('bob@example.com'));
        $this->assertError(403);

        $this->request('POST', $this->url('/cancel'));
        $this->assertError(401);

        self::assertNull($this->request('GET', $this->url())['cancelledAt']);
    }

    /**
     * @return array<mixed>
     */
    private function book(int $seats, User $as): array
    {
        return $this->request('POST', $this->url('/bookings'), ['seats' => $seats], as: $as);
    }

    private function url(string $suffix = ''): string
    {
        return '/api/events/'.$this->event->getId().$suffix;
    }
}
