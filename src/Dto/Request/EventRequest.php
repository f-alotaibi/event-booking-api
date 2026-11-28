<?php

declare(strict_types=1);

namespace App\Dto\Request;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Body of POST /api/events (create) and PUT /api/events/{id} (full replace).
 * The defaults let a missing field reach the validator and come back as a 422 violation.
 */
final readonly class EventRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 200)]
        public string $title = '',
        #[Assert\NotBlank, Assert\Length(max: 200)]
        public string $venue = '',
        #[Assert\NotNull, Assert\GreaterThan('now', message: 'The event must start in the future.')]
        public ?\DateTimeImmutable $startsAt = null,
        #[Assert\Positive, Assert\LessThanOrEqual(100000)]
        public int $capacity = 0,
        #[Assert\Length(max: 5000)]
        public ?string $description = null,
    ) {
    }
}
