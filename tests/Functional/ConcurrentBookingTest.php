<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Event;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;

/**
 * Fires bookings in parallel at the running stack (nginx + php-fpm), each request in
 * its own PHP process and database transaction, the way real clients race each other.
 * The in-process test client can't do this: it handles one request at a time.
 */
final class ConcurrentBookingTest extends ApiTestCase
{
    private User $organizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->organizer = $this->createUser('olga@example.com', [User::ROLE_ORGANIZER]);
    }

    public function testParallelBookingsNeverOverbook(): void
    {
        $event = $this->createEvent($this->organizer, capacity: 3);
        $users = array_map(fn (int $i): User => $this->createUser("user$i@example.com"), range(1, 10));

        $statuses = $this->bookInParallel($event, array_map(static fn (User $u): array => [$u, 1], $users));

        self::assertSame([201 => 3, 409 => 7], $this->countStatuses($statuses));
        self::assertSame(3, $this->bookedSeats($event));
        self::assertSame(3, $this->confirmedSeats($event));
    }

    public function testParallelBookingsByOneUserRespectTheLimit(): void
    {
        $event = $this->createEvent($this->organizer, capacity: 100);
        $bob = $this->createUser('bob@example.com');

        $statuses = $this->bookInParallel($event, array_fill(0, 5, [$bob, 2]));

        // 2 + 2 seats fit under the limit of 5; every further 2 would make 6.
        self::assertSame([201 => 2, 409 => 3], $this->countStatuses($statuses));
        self::assertSame(4, $this->confirmedSeats($event));
    }

    public function testTheDatabaseRefusesOverbookingEvenWithoutTheLock(): void
    {
        $event = $this->createEvent($this->organizer, capacity: 3);

        $this->expectException(DriverException::class);
        $this->expectExceptionMessage('chk_events_booked_seats');
        $this->connection()->executeStatement('UPDATE events SET booked_seats = 4 WHERE id = ?', [$event->getId()]);
    }

    /**
     * Sends every booking at once and waits for all of them.
     *
     * @param list<array{User, int}> $bookings user and seats
     *
     * @return list<int> the response status codes
     */
    private function bookInParallel(Event $event, array $bookings): array
    {
        $url = $_ENV['API_BASE_URL'].'/api/events/'.$event->getId().'/bookings';
        $multi = curl_multi_init();
        $handles = [];
        foreach ($bookings as [$user, $seats]) {
            $handle = curl_init($url);
            curl_setopt_array($handle, [
                \CURLOPT_POST => true,
                \CURLOPT_POSTFIELDS => json_encode(['seats' => $seats], \JSON_THROW_ON_ERROR),
                \CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Bearer '.$this->tokenFor($user)],
                \CURLOPT_RETURNTRANSFER => true,
                \CURLOPT_TIMEOUT => 30,
            ]);
            curl_multi_add_handle($multi, $handle);
            $handles[] = $handle;
        }

        do {
            curl_multi_exec($multi, $running);
            curl_multi_select($multi);
        } while ($running > 0);

        $statuses = [];
        foreach ($handles as $handle) {
            $statuses[] = curl_getinfo($handle, \CURLINFO_RESPONSE_CODE);
            curl_multi_remove_handle($multi, $handle);
        }
        curl_multi_close($multi);

        return $statuses;
    }

    /**
     * @param list<int> $statuses
     *
     * @return array<int, int> status => how many times
     */
    private function countStatuses(array $statuses): array
    {
        $counts = array_count_values($statuses);
        ksort($counts);

        return $counts;
    }

    /** The counter on the event row. */
    private function bookedSeats(Event $event): int
    {
        return (int) $this->connection()->fetchOne('SELECT booked_seats FROM events WHERE id = ?', [$event->getId()]);
    }

    /** The seats actually held by confirmed bookings. */
    private function confirmedSeats(Event $event): int
    {
        return (int) $this->connection()->fetchOne(
            "SELECT COALESCE(SUM(seats), 0) FROM bookings WHERE event_id = ? AND status = 'confirmed'",
            [$event->getId()],
        );
    }

    private function connection(): Connection
    {
        return static::getContainer()->get(Connection::class);
    }
}
