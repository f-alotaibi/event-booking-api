<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;

final class EventApiTest extends ApiTestCase
{
    public function testListIsPublicPaginatedAndSoonestFirst(): void
    {
        $organizer = $this->createUser('olga@example.com', [User::ROLE_ORGANIZER]);
        $this->createEvent($organizer, 'Later', startsAt: '+3 months');
        $this->createEvent($organizer, 'Soonest', startsAt: '+1 week');
        $this->createEvent($organizer, 'Middle', startsAt: '+1 month');

        $body = $this->request('GET', '/api/events?page=1&limit=2');

        $this->assertStatus(200);
        self::assertSame(3, $body['total']);
        self::assertSame(1, $body['page']);
        self::assertSame(2, $body['limit']);
        self::assertSame(['Soonest', 'Middle'], array_column($body['items'], 'title'));

        $body = $this->request('GET', '/api/events?page=2&limit=2');
        self::assertSame(['Later'], array_column($body['items'], 'title'));
    }

    public function testListRejectsAnOutOfRangeLimit(): void
    {
        $this->request('GET', '/api/events?limit=101');

        $this->assertError(400);
    }

    public function testShowIsPublicAndHidesTheOrganizerEmail(): void
    {
        $organizer = $this->createUser('olga@example.com', [User::ROLE_ORGANIZER]);
        $event = $this->createEvent($organizer, capacity: 30);

        $body = $this->request('GET', '/api/events/'.$event->getId());

        $this->assertStatus(200);
        self::assertSame('Symfony meetup', $body['title']);
        self::assertSame(30, $body['availableSeats']);
        self::assertSame(['id' => $organizer->getId(), 'name' => 'Test User'], $body['organizer']);
    }

    public function testShowUnknownEventIs404(): void
    {
        $this->request('GET', '/api/events/999');

        $body = $this->assertError(404);
        self::assertSame('Not Found', $body['message'], 'No internal class names in the message.');
    }

    public function testOrganizerCreatesAnEvent(): void
    {
        $organizer = $this->createUser('olga@example.com', [User::ROLE_ORGANIZER]);

        $body = $this->request('POST', '/api/events', $this->payload(), as: $organizer);

        $this->assertStatus(201);
        self::assertSame('Symfony meetup', $body['title']);
        self::assertSame(0, $body['bookedSeats']);
        self::assertSame($organizer->getId(), $body['organizer']['id']);
        self::assertStringEndsWith('/api/events/'.$body['id'], (string) $this->client->getResponse()->headers->get('Location'));
    }

    public function testAttendeeCannotCreateAnEvent(): void
    {
        $attendee = $this->createUser('bob@example.com');

        $this->request('POST', '/api/events', $this->payload(), as: $attendee);

        $this->assertError(403);
    }

    public function testCreatingAnEventRequiresAToken(): void
    {
        $this->request('POST', '/api/events', $this->payload());

        $this->assertError(401);
    }

    public function testCreateValidatesThePayload(): void
    {
        $organizer = $this->createUser('olga@example.com', [User::ROLE_ORGANIZER]);

        $body = $this->request('POST', '/api/events', $this->payload(title: '', startsAt: '-1 day', capacity: 0), as: $organizer);

        $this->assertError(422);
        $paths = array_column($body['violations'], 'propertyPath');
        sort($paths);
        self::assertSame(['capacity', 'startsAt', 'title'], $paths);
    }

    public function testOwnerUpdatesTheirEvent(): void
    {
        $organizer = $this->createUser('olga@example.com', [User::ROLE_ORGANIZER]);
        $event = $this->createEvent($organizer);

        $body = $this->request('PUT', '/api/events/'.$event->getId(), $this->payload(title: 'Renamed', capacity: 80), as: $organizer);

        $this->assertStatus(200);
        self::assertSame('Renamed', $body['title']);
        self::assertSame(80, $body['capacity']);
    }

    public function testAnotherOrganizerCannotUpdateTheEvent(): void
    {
        $owner = $this->createUser('olga@example.com', [User::ROLE_ORGANIZER]);
        $other = $this->createUser('omar@example.com', [User::ROLE_ORGANIZER]);
        $event = $this->createEvent($owner);

        $this->request('PUT', '/api/events/'.$event->getId(), $this->payload(title: 'Hijacked'), as: $other);

        $this->assertError(403);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $title = 'Symfony meetup', string $startsAt = '+1 month', int $capacity = 50): array
    {
        return [
            'title' => $title,
            'description' => 'Talks and pizza.',
            'venue' => 'Riyadh',
            'startsAt' => new \DateTimeImmutable($startsAt)->format(\DATE_ATOM),
            'capacity' => $capacity,
        ];
    }
}
