<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Request\BookingRequest;
use App\Dto\Response\BookingView;
use App\Entity\Booking;
use App\Entity\Event;
use App\Entity\User;
use App\Repository\BookingRepository;
use App\Security\BookingVoter;
use App\Service\BookingService;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Every route here needs a token (the catch-all ^/api rule in security.yaml).
 */
#[Route('/api', format: 'json')]
#[OA\Tag(name: 'Bookings')]
final class BookingController extends AbstractController
{
    public function __construct(private readonly BookingService $bookingService)
    {
    }

    #[Route('/events/{id}/bookings', name: 'api_bookings_create', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[OA\Post(summary: 'Book seats; a confirmation email follows')]
    #[OA\Response(response: 201, description: 'The booking', content: new Model(type: BookingView::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid token')]
    #[OA\Response(response: 404, description: 'No such event')]
    #[OA\Response(response: 409, description: 'Not enough seats, over 5 seats for this user, the event is cancelled or has started, or it is your own event')]
    #[OA\Response(response: 422, description: 'seats outside 1-5')]
    public function book(Event $event, #[MapRequestPayload] BookingRequest $request, #[CurrentUser] User $user): JsonResponse
    {
        $booking = $this->bookingService->book($event, $user, $request->seats);

        return $this->json(BookingView::fromEntity($booking), Response::HTTP_CREATED);
    }

    #[Route('/bookings', name: 'api_bookings_mine', methods: ['GET'])]
    #[OA\Get(summary: 'My bookings, newest first')]
    #[OA\Response(response: 200, description: 'Including cancelled ones', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: BookingView::class))))]
    #[OA\Response(response: 401, description: 'Missing or invalid token')]
    public function mine(BookingRepository $bookings, #[CurrentUser] User $user): JsonResponse
    {
        return $this->json(array_map(BookingView::fromEntity(...), $bookings->findForUser($user)));
    }

    #[Route('/bookings/{id}/cancel', name: 'api_bookings_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[OA\Post(summary: 'Cancel a booking and free its seats')]
    #[OA\Response(response: 200, description: 'The cancelled booking', content: new Model(type: BookingView::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid token')]
    #[OA\Response(response: 404, description: 'No such booking, or not yours')]
    #[OA\Response(response: 409, description: 'Already cancelled, or the event has started')]
    // Someone else's booking answers exactly like a missing one (404, not 403), so
    // nobody can learn which booking ids exist by trying them.
    #[IsGranted(BookingVoter::CANCEL, subject: 'booking', message: 'Not Found', statusCode: 404)]
    public function cancel(Booking $booking): JsonResponse
    {
        return $this->json(BookingView::fromEntity($this->bookingService->cancel($booking)));
    }
}
