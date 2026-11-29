<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Component\Routing\RouterInterface;

final class ApiDocTest extends ApiTestCase
{
    public function testSwaggerUiIsPublic(): void
    {
        $this->client->request('GET', '/api/doc');

        $this->assertStatus(200);
        self::assertStringContainsString('swagger-ui', (string) $this->client->getResponse()->getContent());
    }

    /**
     * Fails when an endpoint is added without showing up in the docs.
     */
    public function testEveryApiRouteIsDocumented(): void
    {
        $doc = $this->request('GET', '/api/doc.json');
        $this->assertStatus(200);

        $documented = [];
        foreach ($doc['paths'] as $path => $operations) {
            foreach (array_keys($operations) as $method) {
                $documented[] = strtoupper((string) $method).' '.$path;
            }
        }

        $routes = [];
        foreach (static::getContainer()->get(RouterInterface::class)->getRouteCollection() as $route) {
            if (!str_starts_with($route->getPath(), '/api/') || str_starts_with($route->getPath(), '/api/doc')) {
                continue;
            }
            foreach ($route->getMethods() as $method) {
                $routes[] = $method.' '.$route->getPath();
            }
        }

        sort($documented);
        sort($routes);
        self::assertSame($routes, $documented);
    }
}
