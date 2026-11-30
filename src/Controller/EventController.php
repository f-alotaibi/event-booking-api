<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Request\EventRequest;
use App\Dto\Response\EventPage;
use App\Dto\Response\EventView;
use App\Entity\Event;
use App\Entity\User;
use App\Repository\EventRepository;
use App\Security\EventVoter;
use App\Service\EventService;
use Nelmio\ApiDocBundle\Attribute\Model;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/events', format: 'json')]
#[OA\Tag(name: 'Events')]
final class EventController extends AbstractController
{
    public function __construct(private readonly EventService $events)
    {
    }

    #[Route('', name: 'api_events_list', methods: ['GET'])]
    #[Security(name: null)]
    #[OA\Get(summary: 'List events, soonest first')]
    #[OA\Response(response: 200, description: 'One page of events', content: new Model(type: EventPage::class))]
    #[OA\Response(response: 400, description: 'page < 1, or limit outside 1-100')]
    public function list(
        EventRepository $repository,
        #[MapQueryParameter(options: ['min_range' => 1], validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        int $page = 1,
        #[MapQueryParameter(options: ['min_range' => 1, 'max_range' => 100], validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        int $limit = 20,
    ): JsonResponse {
        $result = $repository->findPage($page, $limit);

        return $this->json(new EventPage(
            array_map(EventView::fromEntity(...), $result['items']),
            $page,
            $limit,
            $result['total'],
        ));
    }

    /**
     * Doctrine loads the Event from {id}; a missing one becomes a 404.
     */
    #[Route('/{id}', name: 'api_events_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[Security(name: null)]
    #[OA\Get(summary: 'Show an event')]
    #[OA\Response(response: 200, description: 'The event', content: new Model(type: EventView::class))]
    #[OA\Response(response: 404, description: 'No such event')]
    public function show(Event $event): JsonResponse
    {
        return $this->json(EventView::fromEntity($event));
    }

    #[Route('', name: 'api_events_create', methods: ['POST'])]
    #[OA\Post(summary: 'Create an event (organizers only)')]
    #[OA\Response(response: 201, description: 'The new event; its URL is in the Location header', content: new Model(type: EventView::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid token')]
    #[OA\Response(response: 403, description: 'Not an organizer')]
    #[OA\Response(response: 422, description: 'Invalid fields')]
    #[IsGranted(User::ROLE_ORGANIZER)]
    public function create(#[MapRequestPayload] EventRequest $request, #[CurrentUser] User $user): JsonResponse
    {
        $event = $this->events->create($user, $request);

        return $this->json(EventView::fromEntity($event), Response::HTTP_CREATED, [
            'Location' => $this->generateUrl('api_events_show', ['id' => $event->getId()]),
        ]);
    }

    #[Route('/{id}/cancel', name: 'api_events_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[OA\Post(summary: 'Cancel an event (its organizer only); every booking is cancelled and its attendee emailed')]
    #[OA\Response(response: 200, description: 'The cancelled event', content: new Model(type: EventView::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid token')]
    #[OA\Response(response: 403, description: 'Not this event\'s organizer')]
    #[OA\Response(response: 404, description: 'No such event')]
    #[OA\Response(response: 409, description: 'Already cancelled, or the event has started')]
    #[IsGranted(EventVoter::EDIT, subject: 'event')]
    public function cancel(Event $event): JsonResponse
    {
        return $this->json(EventView::fromEntity($this->events->cancel($event)));
    }

    #[Route('/{id}', name: 'api_events_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[OA\Put(summary: 'Replace an event (its organizer only)')]
    #[OA\Response(response: 200, description: 'The updated event', content: new Model(type: EventView::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid token')]
    #[OA\Response(response: 403, description: 'Not this event\'s organizer')]
    #[OA\Response(response: 404, description: 'No such event')]
    #[OA\Response(response: 409, description: 'Capacity below the seats already booked, or the event is cancelled')]
    #[OA\Response(response: 422, description: 'Invalid fields')]
    #[IsGranted(EventVoter::EDIT, subject: 'event')]
    public function update(Event $event, #[MapRequestPayload] EventRequest $request): JsonResponse
    {
        return $this->json(EventView::fromEntity($this->events->update($event, $request)));
    }
}
