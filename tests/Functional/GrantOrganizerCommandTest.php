<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class GrantOrganizerCommandTest extends ApiTestCase
{
    public function testAGrantedUserCanCreateEvents(): void
    {
        $bob = $this->createUser('bob@example.com');

        $tester = $this->command();
        $tester->execute(['email' => 'BOB@example.com']);

        $tester->assertCommandIsSuccessful();
        $this->request('POST', '/api/events', [
            'title' => 'Meetup', 'venue' => 'Riyadh', 'startsAt' => new \DateTimeImmutable('+1 month')->format(\DATE_ATOM), 'capacity' => 10,
        ], as: $bob);
        $this->assertStatus(201);
    }

    public function testAnUnknownEmailFails(): void
    {
        $tester = $this->command();
        $tester->execute(['email' => 'nobody@example.com']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('No user with the email', $tester->getDisplay());
    }

    private function command(): CommandTester
    {
        $kernel = $this->client->getKernel();

        return new CommandTester(new Application($kernel)->find('app:user:grant-organizer'));
    }
}
