<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Request\RegisterRequest;
use App\Dto\Response\UserView;
use App\Entity\User;
use App\Service\UserRegistration;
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
final class AuthController extends AbstractController
{
    #[Route('/register', name: 'api_auth_register', methods: ['POST'])]
    public function register(#[MapRequestPayload] RegisterRequest $request, UserRegistration $registration): JsonResponse
    {
        $user = $registration->register($request);

        return $this->json(UserView::fromEntity($user), Response::HTTP_CREATED);
    }

    /**
     * The user the bearer token belongs to.
     */
    #[Route('/me', name: 'api_auth_me', methods: ['GET'])]
    public function me(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json(UserView::fromEntity($user));
    }
}
