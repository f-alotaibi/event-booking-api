<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Organizers can create events, so nobody can pick that role at sign-up:
 * an operator grants it here, to an account that already exists.
 */
#[AsCommand(name: 'app:user:grant-organizer', description: 'Let an existing user create events')]
final readonly class GrantOrganizerCommand
{
    public function __construct(
        private UserRepository $users,
        private EntityManagerInterface $em,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument(description: 'The user\'s email')] string $email): int
    {
        $user = $this->users->findByEmail($email);
        if (null === $user) {
            $io->error(\sprintf('No user with the email "%s".', $email));

            return Command::FAILURE;
        }

        if ($user->isOrganizer()) {
            $io->note(\sprintf('%s is already an organizer.', $user->getEmail()));

            return Command::SUCCESS;
        }

        $user->grantOrganizer();
        $this->em->flush();
        $io->success(\sprintf('%s is now an organizer.', $user->getEmail()));

        return Command::SUCCESS;
    }
}
