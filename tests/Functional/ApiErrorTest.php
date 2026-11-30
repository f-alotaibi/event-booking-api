<?php

declare(strict_types=1);

namespace App\Tests\Functional;

/**
 * Errors are JSON even when the client doesn't ask for JSON, and outside /api too.
 */
final class ApiErrorTest extends ApiTestCase
{
    public function testAnUnknownUrlIsAJson404(): void
    {
        $this->client->request('GET', '/api/nope', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$this->tokenFor($this->createUser('bob@example.com'))]);

        $this->assertError(404);
    }

    public function testAUrlOutsideTheApiIsAJson404(): void
    {
        $this->client->request('GET', '/');

        $this->assertError(404);
    }

    public function testAWrongMethodIsA405WithTheAllowedOnes(): void
    {
        $this->request('DELETE', '/api/events');

        $this->assertError(405);
        self::assertSame('GET, POST', $this->client->getResponse()->headers->get('Allow'));
    }

    public function testValidationErrorsListTheFields(): void
    {
        $body = $this->request('POST', '/api/auth/register', ['email' => 'nope']);

        $this->assertError(422);
        self::assertSame('Invalid fields.', $body['message']);
        self::assertContains('email', array_column($body['violations'], 'propertyPath'));
    }
}
