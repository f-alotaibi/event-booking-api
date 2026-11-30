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
 * Demotes an organizer back to a regular attendee: they can no longer create events
 * or edit the ones they organize. Their events stay listed and bookable.
 */
#[AsCommand(name: 'app:user:grant-attendee', description: 'Demote an organizer to attendee')]
final readonly class GrantAttendeeCommand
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

        if (!$user->isOrganizer()) {
            $io->note(\sprintf('%s is already an attendee.', $user->getEmail()));

            return Command::SUCCESS;
        }

        $user->revokeOrganizer();
        $this->em->flush();
        $io->success(\sprintf('%s is now an attendee.', $user->getEmail()));

        return Command::SUCCESS;
    }
}
