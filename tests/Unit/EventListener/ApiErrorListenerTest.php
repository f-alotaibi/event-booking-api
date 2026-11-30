<?php

declare(strict_types=1);

namespace App\Tests\Unit\EventListener;

use App\EventListener\ApiErrorListener;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class ApiErrorListenerTest extends TestCase
{
    public function testAnUnexpectedExceptionBecomesAGeneric500(): void
    {
        $event = $this->event('/api/events', new \RuntimeException('SQLSTATE[HY000]: secret details'));

        new ApiErrorListener()($event);

        $response = $event->getResponse();
        self::assertNotNull($response);
        self::assertSame(500, $response->getStatusCode());
        self::assertSame('{"code":500,"message":"An unexpected error occurred."}', $response->getContent());
    }

    public function testUrlsOutsideTheApiGetJsonToo(): void
    {
        $event = $this->event('/', new \RuntimeException('boom'));

        new ApiErrorListener()($event);

        self::assertSame('application/json', $event->getResponse()?->headers->get('Content-Type'));
    }

    private function event(string $path, \Throwable $exception): ExceptionEvent
    {
        return new ExceptionEvent(
            $this->createStub(HttpKernelInterface::class),
            Request::create($path),
            HttpKernelInterface::MAIN_REQUEST,
            $exception,
        );
    }
}
