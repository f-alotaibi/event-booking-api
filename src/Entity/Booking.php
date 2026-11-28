<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\BookingStatus;
use App\Exception\BookingRuleViolation;
use App\Repository\BookingRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * A user's reservation of one or more seats for an event.
 * Cancelling keeps the row (status "cancelled"), so the history stays.
 */
#[ORM\Entity(repositoryClass: BookingRepository::class)]
#[ORM\Table(name: 'bookings')]
// What countConfirmedSeats() filters on.
#[ORM\Index(name: 'idx_bookings_event_user_status', columns: ['event_id', 'user_id', 'status'])]
// What findForUser() filters and sorts on.
#[ORM\Index(name: 'idx_bookings_user_created', columns: ['user_id', 'created_at'])]
class Booking
{
    /** Shared by the request validation (BookingRequest) and the service's running total. */
    public const int MAX_SEATS_PER_USER_PER_EVENT = 5;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Event::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Event $event;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private User $user;

    #[ORM\Column(type: 'smallint')]
    private int $seats;

    #[ORM\Column(length: 20, enumType: BookingStatus::class)]
    private BookingStatus $status = BookingStatus::Confirmed;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $cancelledAt = null;

    public function __construct(Event $event, User $user, int $seats, \DateTimeImmutable $now)
    {
        if ($seats < 1) {
            throw new \InvalidArgumentException('A booking needs at least one seat.');
        }

        $this->event = $event;
        $this->user = $user;
        $this->seats = $seats;
        $this->createdAt = $now;
    }

    /**
     * @throws BookingRuleViolation
     */
    public function cancel(\DateTimeImmutable $now): void
    {
        if (BookingStatus::Cancelled === $this->status) {
            throw new BookingRuleViolation('This booking is already cancelled.');
        }

        $this->status = BookingStatus::Cancelled;
        $this->cancelledAt = $now;
    }

    public function isOwnedBy(User $user): bool
    {
        return null !== $user->getId() && $this->user->getId() === $user->getId();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEvent(): Event
    {
        return $this->event;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getSeats(): int
    {
        return $this->seats;
    }

    public function getStatus(): BookingStatus
    {
        return $this->status;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getCancelledAt(): ?\DateTimeImmutable
    {
        return $this->cancelledAt;
    }
}
