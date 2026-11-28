<?php

declare(strict_types=1);

namespace App\Dto\Request;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Body of POST /api/events (create) and PUT /api/events/{id} (full replace).
 * The defaults let a missing field reach the validator and come back as a 422 violation.
 */
#[OA\Schema(required: ['title', 'venue', 'startsAt', 'capacity'])]
final readonly class EventRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 200)]
        #[OA\Property(example: 'Symfony meetup')]
        public string $title = '',
        #[Assert\NotBlank, Assert\Length(max: 200)]
        #[OA\Property(example: 'Riyadh Front, Hall 3')]
        public string $venue = '',
        #[Assert\NotNull, Assert\GreaterThan('now', message: 'The event must start in the future.')]
        #[OA\Property(example: '2027-03-01T18:00:00+03:00')]
        public ?\DateTimeImmutable $startsAt = null,
        #[Assert\Positive, Assert\LessThanOrEqual(100000)]
        #[OA\Property(example: 50)]
        public int $capacity = 0,
        #[Assert\Length(max: 5000)]
        #[OA\Property(example: 'Talks and pizza.')]
        public ?string $description = null,
    ) {
    }
}
