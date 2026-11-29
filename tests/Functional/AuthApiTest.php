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

        $body = $this->assertError(409);
        self::assertSame('This email is already registered.', $body['message']);
    }

    public function testRegisterValidatesThePayload(): void
    {
        $body = $this->request('POST', '/api/auth/register', ['email' => 'not-an-email', 'password' => 'short', 'role' => 'admin']);

        $this->assertError(422);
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

        $this->assertError(401);
    }

    public function testProtectedEndpointRequiresAToken(): void
    {
        $this->request('GET', '/api/auth/me');

        $body = $this->assertError(401);
        self::assertSame('JWT Token not found', $body['message']);
    }

    public function testAGarbageTokenIsRejected(): void
    {
        $this->client->request('GET', '/api/auth/me', server: ['HTTP_AUTHORIZATION' => 'Bearer nope']);

        $body = $this->assertError(401);
        self::assertSame('Invalid JWT Token', $body['message']);
    }

    public function testMalformedJsonIsABadRequest(): void
    {
        $this->client->request('POST', '/api/auth/register', server: ['CONTENT_TYPE' => 'application/json'], content: '{"email":');

        $this->assertError(400);
    }
}
