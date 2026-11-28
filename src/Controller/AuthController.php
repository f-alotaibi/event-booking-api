<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Request\RegisterRequest;
use App\Dto\Response\UserView;
use App\Entity\User;
use App\Service\UserRegistration;
use Nelmio\ApiDocBundle\Attribute\Model;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/**
 * POST /api/auth/login has no action here: the "login" firewall answers it
 * (json_login + LexikJWT, see config/packages/security.yaml).
 */
#[Route('/api/auth', format: 'json')]
#[OA\Tag(name: 'Auth')]
final class AuthController extends AbstractController
{
    #[Route('/register', name: 'api_auth_register', methods: ['POST'])]
    #[Security(name: null)]
    #[OA\Post(summary: 'Create an account')]
    #[OA\Response(response: 201, description: 'The new user', content: new Model(type: UserView::class))]
    #[OA\Response(response: 409, description: 'The email is already registered')]
    #[OA\Response(response: 422, description: 'Invalid fields')]
    public function register(#[MapRequestPayload] RegisterRequest $request, UserRegistration $registration): JsonResponse
    {
        $user = $registration->register($request);

        return $this->json(UserView::fromEntity($user), Response::HTTP_CREATED);
    }

    /**
     * The user the bearer token belongs to.
     */
    #[Route('/me', name: 'api_auth_me', methods: ['GET'])]
    #[OA\Get(summary: 'The logged-in user')]
    #[OA\Response(response: 200, description: 'The user', content: new Model(type: UserView::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid token')]
    public function me(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json(UserView::fromEntity($user));
    }
}
