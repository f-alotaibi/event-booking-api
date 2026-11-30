<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Event;
use App\Entity\User;

final class BookingApiTest extends ApiTestCase
{
    private User $organizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->organizer = $this->createUser('olga@example.com', [User::ROLE_ORGANIZER]);
    }

    public function testBookingSeats(): void
    {
        $event = $this->createEvent($this->organizer, capacity: 10);
        $bob = $this->createUser('bob@example.com');

        $body = $this->book($event, 2, $bob);

        $this->assertStatus(201);
        self::assertSame(2, $body['seats']);
        self::assertSame('confirmed', $body['status']);
        self::assertSame($event->getId(), $body['event']['id']);
        self::assertSame(8, $this->availableSeats($event));
    }

    public function testBookingRequiresAToken(): void
    {
        $event = $this->createEvent($this->organizer);

        $this->request('POST', '/api/events/'.$event->getId().'/bookings', ['seats' => 1]);

        $this->assertError(401);
    }

    public function testBookingAnUnknownEventIs404(): void
    {
        $this->book(999, 1, $this->createUser('bob@example.com'));

        $this->assertError(404);
    }

    public function testSeatsMustBeBetweenOneAndFive(): void
    {
        $event = $this->createEvent($this->organizer);
        $bob = $this->createUser('bob@example.com');

        foreach ([0, 6] as $seats) {
            $body = $this->book($event, $seats, $bob);

            $this->assertError(422);
            self::assertSame('seats', $body['violations'][0]['propertyPath']);
        }
    }

    public function testBookingMoreSeatsThanLeftIsAConflict(): void
    {
        $event = $this->createEvent($this->organizer, capacity: 3);
        $this->book($event, 2, $this->createUser('ann@example.com'));

        $this->book($event, 2, $this->createUser('bob@example.com'));

        $body = $this->assertError(409);
        self::assertSame('Not enough seats available: requested 2, only 1 left.', $body['message']);
        self::assertSame(1, $this->availableSeats($event));
    }

    public function testTheLastSeatCanBeBooked(): void
    {
        $event = $this->createEvent($this->organizer, capacity: 3);
        $this->book($event, 2, $this->createUser('ann@example.com'));

        $this->book($event, 1, $this->createUser('bob@example.com'));

        $this->assertStatus(201);
        self::assertSame(0, $this->availableSeats($event));
    }

    public function testTheLimitCountsAUsersEarlierBookings(): void
    {
        $event = $this->createEvent($this->organizer);
        $bob = $this->createUser('bob@example.com');

        $this->book($event, 3, $bob);
        $this->assertStatus(201);

        $this->book($event, 3, $bob);
        $body = $this->assertError(409);
        self::assertSame('A user may book at most 5 seats per event (already booked 3, requested 3).', $body['message']);

        $this->book($event, 2, $bob);
        $this->assertStatus(201);
    }

    public function testTheLimitIsPerUser(): void
    {
        $event = $this->createEvent($this->organizer);
        $this->book($event, 5, $this->createUser('ann@example.com'));

        $this->book($event, 5, $this->createUser('bob@example.com'));

        $this->assertStatus(201);
    }

    public function testAStartedEventCannotBeBooked(): void
    {
        $event = $this->createEvent($this->organizer, startsAt: '-1 hour');

        $this->book($event, 1, $this->createUser('bob@example.com'));

        $body = $this->assertError(409);
        self::assertSame('This event has already started.', $body['message']);
    }

    public function testAnOrganizerCannotBookTheirOwnEvent(): void
    {
        $event = $this->createEvent($this->organizer);

        $this->book($event, 1, $this->organizer);

        $body = $this->assertError(409);
        self::assertSame('Organizers can\'t book their own events.', $body['message']);
        self::assertSame(50, $this->availableSeats($event));
    }

    public function testAnOrganizerCanBookSomeoneElsesEvent(): void
    {
        $event = $this->createEvent($this->createUser('otto@example.com', [User::ROLE_ORGANIZER]));

        $this->book($event, 1, $this->organizer);

        $this->assertStatus(201);
    }

    public function testListingShowsOnlyMyBookingsNewestFirst(): void
    {
        $first = $this->createEvent($this->organizer, 'First');
        $second = $this->createEvent($this->organizer, 'Second');
        $bob = $this->createUser('bob@example.com');
        $this->book($first, 1, $bob);
        $this->book($second, 1, $bob);
        $this->book($first, 1, $this->createUser('ann@example.com'));

        $body = $this->request('GET', '/api/bookings', as: $bob);

        $this->assertStatus(200);
        self::assertSame(['Second', 'First'], array_column(array_column($body, 'event'), 'title'));
    }

    public function testCancellingFreesTheSeatsForOthers(): void
    {
        $event = $this->createEvent($this->organizer, capacity: 2);
        $bob = $this->createUser('bob@example.com');
        $booking = $this->book($event, 2, $bob);

        $body = $this->request('POST', '/api/bookings/'.$booking['id'].'/cancel', as: $bob);

        $this->assertStatus(200);
        self::assertSame('cancelled', $body['status']);
        self::assertNotNull($body['cancelledAt']);
        self::assertSame(2, $this->availableSeats($event));

        $this->book($event, 2, $this->createUser('ann@example.com'));
        $this->assertStatus(201);
    }

    public function testOnlyTheOwnerCanCancel(): void
    {
        $event = $this->createEvent($this->organizer);
        $booking = $this->book($event, 1, $this->createUser('bob@example.com'));

        $this->request('POST', '/api/bookings/'.$booking['id'].'/cancel', as: $this->createUser('ann@example.com'));

        $this->assertError(403);
    }

    public function testABookingCannotBeCancelledTwice(): void
    {
        $event = $this->createEvent($this->organizer);
        $bob = $this->createUser('bob@example.com');
        $booking = $this->book($event, 1, $bob);
        $this->request('POST', '/api/bookings/'.$booking['id'].'/cancel', as: $bob);

        $this->request('POST', '/api/bookings/'.$booking['id'].'/cancel', as: $bob);

        $body = $this->assertError(409);
        self::assertSame('This booking is already cancelled.', $body['message']);
    }

    public function testCancellingAfterTheEventStartedIsAConflict(): void
    {
        $event = $this->createEvent($this->organizer, startsAt: '+1 hour');
        $bob = $this->createUser('bob@example.com');
        $booking = $this->book($event, 1, $bob);
        $this->moveEventStart($event, '-1 minute');

        $this->request('POST', '/api/bookings/'.$booking['id'].'/cancel', as: $bob);

        $this->assertError(409);
    }

    /**
     * @return array<mixed>
     */
    private function book(Event|int $event, int $seats, User $as): array
    {
        $id = $event instanceof Event ? $event->getId() : $event;

        return $this->request('POST', '/api/events/'.$id.'/bookings', ['seats' => $seats], as: $as);
    }

    private function availableSeats(Event $event): int
    {
        return $this->request('GET', '/api/events/'.$event->getId())['availableSeats'];
    }

    /**
     * Rewrites the start time in the database: the API rightly refuses past dates.
     */
    private function moveEventStart(Event $event, string $startsAt): void
    {
        static::getContainer()->get('doctrine.dbal.default_connection')->update(
            'events',
            ['starts_at' => new \DateTimeImmutable($startsAt)->format('Y-m-d H:i:s')],
            ['id' => $event->getId()],
        );
    }
}
