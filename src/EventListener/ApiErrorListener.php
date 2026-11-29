<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Every error under /api becomes {"code": 409, "message": "...", "violations": [...]},
 * the same shape LexikJWT uses for its 401s, in every environment (Symfony's default
 * hides the message when debug is off, and answers unknown URLs with an HTML page).
 *
 * Runs after Symfony's ErrorListener has turned #[WithHttpStatus] exceptions into
 * HTTP exceptions. Anything else is a bug: a 500 whose details stay in the log.
 */
#[AsEventListener(KernelEvents::EXCEPTION, priority: -10)]
final class ApiErrorListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            return;
        }

        $exception = $event->getThrowable();
        if (!$exception instanceof HttpExceptionInterface) {
            $event->setResponse(new JsonResponse(
                ['code' => 500, 'message' => 'An unexpected error occurred.'],
                Response::HTTP_INTERNAL_SERVER_ERROR,
            ));

            return;
        }

        $status = $exception->getStatusCode();
        $message = $exception->getMessage();
        // Some framework messages name internal classes ("App\Entity\Event" object not found...).
        if ('' === $message || str_contains($message, '\\')) {
            $message = Response::$statusTexts[$status] ?? 'Error';
        }

        $body = ['code' => $status, 'message' => $message];

        $previous = $exception->getPrevious();
        if ($previous instanceof ValidationFailedException) {
            $body['message'] = 'Invalid fields.';
            foreach ($previous->getViolations() as $violation) {
                $body['violations'][] = ['propertyPath' => $violation->getPropertyPath(), 'message' => $violation->getMessage()];
            }
        }

        $event->setResponse(new JsonResponse($body, $status, $exception->getHeaders()));
    }
}
