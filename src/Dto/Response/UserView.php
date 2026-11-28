<?php

declare(strict_types=1);

namespace App\Dto\Response;

use App\Entity\User;

/**
 * What the API shows of a user. Never serialize the entity itself: it holds the password hash.
 */
final readonly class UserView
{
    /**
     * @param list<string> $roles
     */
    public function __construct(
        public int $id,
        public string $email,
        public string $name,
        public array $roles,
    ) {
    }

    public static function fromEntity(User $user): self
    {
        return new self((int) $user->getId(), $user->getEmail(), $user->getName(), $user->getRoles());
    }
}
