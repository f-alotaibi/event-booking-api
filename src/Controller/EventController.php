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
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/events', format: 'json')]
final class EventController extends AbstractController
{
    public function __construct(private readonly EventService $events)
    {
    }

    #[Route('', name: 'api_events_list', methods: ['GET'])]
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
    public function show(Event $event): JsonResponse
    {
        return $this->json(EventView::fromEntity($event));
    }

    #[Route('', name: 'api_events_create', methods: ['POST'])]
    #[IsGranted(User::ROLE_ORGANIZER)]
    public function create(#[MapRequestPayload] EventRequest $request, #[CurrentUser] User $user): JsonResponse
    {
        $event = $this->events->create($user, $request);

        return $this->json(EventView::fromEntity($event), Response::HTTP_CREATED, [
            'Location' => $this->generateUrl('api_events_show', ['id' => $event->getId()]),
        ]);
    }

    #[Route('/{id}', name: 'api_events_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[IsGranted(EventVoter::EDIT, subject: 'event')]
    public function update(Event $event, #[MapRequestPayload] EventRequest $request): JsonResponse
    {
        return $this->json(EventView::fromEntity($this->events->update($event, $request)));
    }
}
