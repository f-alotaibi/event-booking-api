<?php

declare(strict_types=1);

namespace App\Tests\Functional;

final class AuthApiTest extends ApiTestCase
{
    public function testRegisterCreatesAnAttendeeByDefault(): void
    {
        $body = $this->request('POST', '/api/auth/register', ['email' => 'Bob@Example.com', 'password' => 'secret123', 'name' => 'Bob']);

        $this->assertStatus(201);
        self::assertSame('bob@example.com', $body['email']);
        self::assertSame('Bob', $body['name']);
        self::assertSame(['ROLE_USER'], $body['roles']);
        self::assertArrayNotHasKey('password', $body);
    }

    public function testRegisterCanCreateAnOrganizer(): void
    {
        $body = $this->request('POST', '/api/auth/register', ['email' => 'olga@example.com', 'password' => 'secret123', 'name' => 'Olga', 'role' => 'organizer']);

        $this->assertStatus(201);
        self::assertContains('ROLE_ORGANIZER', $body['roles']);
    }

    public function testRegisterRejectsADuplicateEmailIgnoringCase(): void
    {
        $this->createUser('bob@example.com');

        $this->request('POST', '/api/auth/register', ['email' => 'BOB@example.com', 'password' => 'secret123', 'name' => 'Bob']);

        $this->assertStatus(409);
    }

    public function testRegisterValidatesThePayload(): void
    {
        $body = $this->request('POST', '/api/auth/register', ['email' => 'not-an-email', 'password' => 'short', 'role' => 'admin']);

        $this->assertStatus(422);
        $paths = array_column($body['violations'], 'propertyPath');
        sort($paths);
        self::assertSame(['email', 'name', 'password', 'role'], $paths);
    }

    public function testLoginReturnsAJwtThatAuthenticates(): void
    {
        $this->createUser('bob@example.com');

        $body = $this->request('POST', '/api/auth/login', ['email' => 'bob@example.com', 'password' => self::PASSWORD]);
        $this->assertStatus(200);
        self::assertIsString($body['token']);

        $this->client->request('GET', '/api/auth/me', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$body['token']]);
        $this->assertStatus(200);
        self::assertSame('bob@example.com', json_decode((string) $this->client->getResponse()->getContent(), true)['email']);
    }

    public function testLoginRejectsAWrongPassword(): void
    {
        $this->createUser('bob@example.com');

        $this->request('POST', '/api/auth/login', ['email' => 'bob@example.com', 'password' => 'wrong-password']);

        $this->assertStatus(401);
    }

    public function testProtectedEndpointRequiresAToken(): void
    {
        $this->request('GET', '/api/auth/me');

        $this->assertStatus(401);
    }
}
