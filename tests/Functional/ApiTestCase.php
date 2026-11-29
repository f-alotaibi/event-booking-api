<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Event;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Base for API tests: a fresh client and an empty database for every test,
 * plus helpers to send JSON and to create users.
 */
abstract class ApiTestCase extends WebTestCase
{
    public const string PASSWORD = 'secret123';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->emptyDatabase();
    }

    /**
     * Sends a JSON request, authenticated as $as when given, and returns the decoded body.
     *
     * @param array<string, mixed>|null $body
     *
     * @return array<mixed>
     */
    protected function request(string $method, string $uri, ?array $body = null, ?User $as = null): array
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        if (null !== $as) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer '.$this->tokenFor($as);
        }

        $content = null === $body ? null : json_encode($body, \JSON_THROW_ON_ERROR);
        $this->client->request($method, $uri, server: $server, content: $content);

        $response = (string) $this->client->getResponse()->getContent();

        return '' === $response ? [] : json_decode($response, true, flags: \JSON_THROW_ON_ERROR);
    }

    protected function tokenFor(User $user): string
    {
        return static::getContainer()->get(JWTTokenManagerInterface::class)->create($user);
    }

    protected function assertStatus(int $expected): void
    {
        $response = $this->client->getResponse();
        self::assertSame($expected, $response->getStatusCode(), 'Response body: '.$response->getContent());
    }

    /**
     * Asserts an error response ({code, message}) with this status, and returns its body.
     *
     * @return array<mixed>
     */
    protected function assertError(int $status): array
    {
        $this->assertStatus($status);

        $response = $this->client->getResponse();
        self::assertSame('application/json', $response->headers->get('Content-Type'));

        $body = json_decode((string) $response->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertSame($status, $body['code']);
        self::assertIsString($body['message']);

        return $body;
    }

    /**
     * @param list<string> $roles
     */
    protected function createUser(string $email, array $roles = []): User
    {
        $container = static::getContainer();
        $user = new User($email, 'Test User', new \DateTimeImmutable(), $roles);
        $user->setPassword($container->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD));

        $em = $container->get(EntityManagerInterface::class);
        $em->persist($user);
        $em->flush();

        return $user;
    }

    protected function createEvent(User $organizer, string $title = 'Symfony meetup', int $capacity = 50, string $startsAt = '+1 month'): Event
    {
        $now = new \DateTimeImmutable();
        $event = new Event($organizer, $title, null, 'Riyadh', $now->modify($startsAt), $capacity, $now);

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->persist($event);
        $em->flush();

        return $event;
    }

    /**
     * Truncates every table except the migrations bookkeeping. Tests commit for real
     * (no rolled-back transaction), so each one starts from an empty schema.
     */
    private function emptyDatabase(): void
    {
        $connection = static::getContainer()->get(Connection::class);
        $tables = array_diff($connection->createSchemaManager()->listTableNames(), ['doctrine_migration_versions']);

        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $table) {
            $connection->executeStatement('TRUNCATE TABLE '.$connection->quoteSingleIdentifier($table));
        }
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
    }
}
