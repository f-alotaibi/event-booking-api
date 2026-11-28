<?php

declare(strict_types=1);

namespace App\Dto\Request;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Body of POST /api/auth/register. The defaults let a missing field reach the
 * validator (and come back as a 422 violation) instead of failing deserialization.
 */
final readonly class RegisterRequest
{
    public const string ROLE_ATTENDEE = 'attendee';
    public const string ROLE_ORGANIZER = 'organizer';

    public function __construct(
        #[Assert\NotBlank, Assert\Email, Assert\Length(max: 180)]
        public string $email = '',
        #[Assert\NotBlank, Assert\Length(min: 8, max: 4096)]
        public string $password = '',
        #[Assert\NotBlank, Assert\Length(max: 100)]
        public string $name = '',
        /** "organizer" may create events; "attendee" may only book. */
        #[Assert\Choice(choices: [self::ROLE_ATTENDEE, self::ROLE_ORGANIZER])]
        public string $role = self::ROLE_ATTENDEE,
    ) {
    }
}
