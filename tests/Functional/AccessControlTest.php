<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Event;
use App\Entity\User;

/**
 * Nobody acts on someone else's events or bookings: not by calling the endpoint with
 * another user's id, and not by naming another user in the request body.
 */
final class AccessControlTest extends ApiTestCase
{
    private User $owner;
    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->createUser('olga@example.com', [User::ROLE_ORGANIZER]);
        $this->event = $this->createEvent($this->owner, 'Original title');
    }

    public function testOnlyTheOrganizerCanEditTheirEvent(): void
    {
        $intruders = [
            'another organizer' => $this->createUser('omar@example.com', [User::ROLE_ORGANIZER]),
            'an attendee' => $this->createUser('bob@example.com'),
        ];

        foreach ($intruders as $who => $intruder) {
            $this->request('PUT', $this->eventUrl(), $this->eventPayload('Hijacked'), as: $intruder);
            self::assertSame(403, $this->client->getResponse()->getStatusCode(), $who);
        }

        $this->request('PUT', $this->eventUrl(), $this->eventPayload('Hijacked'));
        $this->assertError(401);

        self::assertSame('Original title', $this->request('GET', $this->eventUrl())['title']);
    }

    public function testOnlyTheOwnerCanCancelTheirBooking(): void
    {
        $bob = $this->createUser('bob@example.com');
        $booking = $this->request('POST', $this->eventUrl().'/bookings', ['seats' => 2], as: $bob);
        $cancelUrl = '/api/bookings/'.$booking['id'].'/cancel';

        $intruders = [
            'another attendee' => $this->createUser('ann@example.com'),
            "the event's organizer" => $this->owner,
        ];
        foreach ($intruders as $who => $intruder) {
            $this->request('POST', $cancelUrl, as: $intruder);
            // The same answer as for a booking that doesn't exist.
            self::assertSame(404, $this->client->getResponse()->getStatusCode(), $who);
        }

        $this->request('POST', $cancelUrl);
        $this->assertError(401);

        $mine = $this->request('GET', '/api/bookings', as: $bob);
        self::assertSame('confirmed', $mine[0]['status']);
        self::assertSame(48, $this->request('GET', $this->eventUrl())['availableSeats']);
    }

    public function testSomeoneElsesBookingLooksLikeAMissingOne(): void
    {
        $booking = $this->request('POST', $this->eventUrl().'/bookings', ['seats' => 1], as: $this->createUser('bob@example.com'));
        $ann = $this->createUser('ann@example.com');

        $notMine = $this->request('POST', '/api/bookings/'.$booking['id'].'/cancel', as: $ann);
        $missing = $this->request('POST', '/api/bookings/999999/cancel', as: $ann);

        self::assertSame($missing, $notMine);
    }

    public function testBookingListsAreNeverShared(): void
    {
        $this->request('POST', $this->eventUrl().'/bookings', ['seats' => 1], as: $this->createUser('bob@example.com'));

        self::assertSame([], $this->request('GET', '/api/bookings', as: $this->createUser('ann@example.com')));
    }

    public function testAnEventCannotBeCreatedForSomeoneElse(): void
    {
        $omar = $this->createUser('omar@example.com', [User::ROLE_ORGANIZER]);

        $body = $this->request('POST', '/api/events', $this->eventPayload('Mine') + ['organizer' => $this->owner->getId()], as: $omar);

        $this->assertStatus(201);
        self::assertSame($omar->getId(), $body['organizer']['id']);
    }

    public function testAnUpdateCannotChangeTheOrganizerOrTheSeatCount(): void
    {
        $this->request('POST', $this->eventUrl().'/bookings', ['seats' => 3], as: $this->createUser('bob@example.com'));
        $omar = $this->createUser('omar@example.com', [User::ROLE_ORGANIZER]);

        $body = $this->request('PUT', $this->eventUrl(), $this->eventPayload('Renamed') + [
            'organizer' => $omar->getId(),
            'bookedSeats' => 0,
        ], as: $this->owner);

        $this->assertStatus(200);
        self::assertSame($this->owner->getId(), $body['organizer']['id']);
        self::assertSame(3, $body['bookedSeats']);
    }

    public function testABookingCannotBeMadeForSomeoneElse(): void
    {
        $bob = $this->createUser('bob@example.com');
        $ann = $this->createUser('ann@example.com');

        $this->request('POST', $this->eventUrl().'/bookings', ['seats' => 1, 'user' => $bob->getId()], as: $ann);

        $this->assertStatus(201);
        self::assertCount(1, $this->request('GET', '/api/bookings', as: $ann));
        self::assertSame([], $this->request('GET', '/api/bookings', as: $bob));
    }

    private function eventUrl(): string
    {
        return '/api/events/'.$this->event->getId();
    }

    /**
     * @return array<string, mixed>
     */
    private function eventPayload(string $title): array
    {
        return [
            'title' => $title,
            'venue' => 'Riyadh',
            'startsAt' => new \DateTimeImmutable('+1 month')->format(\DATE_ATOM),
            'capacity' => 50,
        ];
    }
}
