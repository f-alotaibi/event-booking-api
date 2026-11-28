<?php

declare(strict_types=1);

namespace App\Dto\Response;

use App\Entity\User;

/**
 * The public face of an event's organizer: never their email.
 */
final readonly class OrganizerView
{
    public function __construct(
        public int $id,
        public string $name,
    ) {
    }

    public static function fromEntity(User $user): self
    {
        return new self((int) $user->getId(), $user->getName());
    }
}
