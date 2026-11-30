<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Event;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * EVENT_EDIT: only the organizer who created an event may change it.
 *
 * @extends Voter<string, Event>
 */
final class EventVoter extends Voter
{
    public const string EDIT = 'EVENT_EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::EDIT === $attribute && $subject instanceof Event;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        // Still an organizer, too: a demoted user loses control of their old events.
        return $user instanceof User && $user->isOrganizer() && $subject->isOrganizedBy($user);
    }
}
