<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class GrantAttendeeCommandTest extends ApiTestCase
{
    public function testADemotedOrganizerCanNoLongerCreateOrEditEvents(): void
    {
        $olga = $this->createUser('olga@example.com', [User::ROLE_ORGANIZER]);
        $event = $this->createEvent($olga);

        $tester = $this->command();
        $tester->execute(['email' => 'OLGA@example.com']);
        $tester->assertCommandIsSuccessful();

        $body = $this->eventPayload();
        $this->request('POST', '/api/events', $body, as: $olga);
        $this->assertError(403);

        $this->request('PUT', '/api/events/'.$event->getId(), $body, as: $olga);
        $this->assertError(403);
    }

    public function testTheirEventsStayVisible(): void
    {
        $olga = $this->createUser('olga@example.com', [User::ROLE_ORGANIZER]);
        $event = $this->createEvent($olga);

        $this->command()->execute(['email' => 'olga@example.com']);

        $this->request('GET', '/api/events/'.$event->getId());
        $this->assertStatus(200);
    }

    public function testAnAttendeeIsLeftAsIs(): void
    {
        $this->createUser('bob@example.com');

        $tester = $this->command();
        $tester->execute(['email' => 'bob@example.com']);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('already an attendee', $tester->getDisplay());
    }

    public function testAnUnknownEmailFails(): void
    {
        $tester = $this->command();
        $tester->execute(['email' => 'nobody@example.com']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
    }

    private function command(): CommandTester
    {
        return new CommandTester(new Application($this->client->getKernel())->find('app:user:grant-attendee'));
    }

    /**
     * @return array<string, mixed>
     */
    private function eventPayload(): array
    {
        return ['title' => 'Meetup', 'venue' => 'Riyadh', 'startsAt' => new \DateTimeImmutable('+1 month')->format(\DATE_ATOM), 'capacity' => 10];
    }
}
