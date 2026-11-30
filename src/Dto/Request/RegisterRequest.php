<?php

declare(strict_types=1);

namespace App\Dto\Request;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Body of POST /api/auth/register. The defaults let a missing field reach the
 * validator (and come back as a 422 violation) instead of failing deserialization.
 */
#[OA\Schema(required: ['email', 'password', 'name'])]
final readonly class RegisterRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Email, Assert\Length(max: 180)]
        #[OA\Property(example: 'bob@example.com')]
        public string $email = '',
        #[Assert\NotBlank, Assert\Length(min: 8, max: 4096)]
        #[OA\Property(example: 'secret123')]
        public string $password = '',
        #[Assert\NotBlank, Assert\Length(max: 100)]
        #[OA\Property(example: 'Bob')]
        public string $name = '',
    ) {
    }
}
