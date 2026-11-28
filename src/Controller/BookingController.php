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
final class BookingController extends AbstractController
{
    public function __construct(private readonly BookingService $bookingService)
    {
    }

    #[Route('/events/{id}/bookings', name: 'api_bookings_create', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function book(Event $event, #[MapRequestPayload] BookingRequest $request, #[CurrentUser] User $user): JsonResponse
    {
        $booking = $this->bookingService->book($event, $user, $request->seats);

        return $this->json(BookingView::fromEntity($booking), Response::HTTP_CREATED);
    }

    #[Route('/bookings', name: 'api_bookings_mine', methods: ['GET'])]
    public function mine(BookingRepository $bookings, #[CurrentUser] User $user): JsonResponse
    {
        return $this->json(array_map(BookingView::fromEntity(...), $bookings->findForUser($user)));
    }

    #[Route('/bookings/{id}/cancel', name: 'api_bookings_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(BookingVoter::CANCEL, subject: 'booking')]
    public function cancel(Booking $booking): JsonResponse
    {
        return $this->json(BookingView::fromEntity($this->bookingService->cancel($booking)));
    }
}
