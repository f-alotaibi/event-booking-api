<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Request\RegisterRequest;
use App\Entity\User;
use App\Exception\EmailAlreadyRegistered;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class UserRegistration
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserRepository $users,
        private UserPasswordHasherInterface $hasher,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws EmailAlreadyRegistered
     */
    public function register(RegisterRequest $request): User
    {
        if ($this->users->emailExists($request->email)) {
            throw new EmailAlreadyRegistered();
        }

        $roles = RegisterRequest::ROLE_ORGANIZER === $request->role ? [User::ROLE_ORGANIZER] : [];
        $user = new User($request->email, $request->name, $this->clock->now(), $roles);
        $user->setPassword($this->hasher->hashPassword($user, $request->password));

        try {
            $this->em->persist($user);
            $this->em->flush();
        } catch (UniqueConstraintViolationException) {
            // Two registrations of the same email at once both pass the check above;
            // the unique index lets only one of them in.
            throw new EmailAlreadyRegistered();
        }

        return $user;
    }
}
