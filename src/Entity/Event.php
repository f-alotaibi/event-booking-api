<?php

declare(strict_types=1);

namespace App\Entity;

use App\Exception\BookingRuleViolation;
use App\Repository\EventRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * An event with a fixed number of seats, owned by the organizer who created it.
 *
 * bookedSeats counts the seats of confirmed bookings. reserveSeats() and releaseSeats()
 * are the only ways to change it, and they define what "overbooked" means.
 */
#[ORM\Entity(repositoryClass: EventRepository::class)]
#[ORM\Table(name: 'events')]
#[ORM\Index(name: 'idx_events_starts_at', columns: ['starts_at'])]
class Event
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private User $organizer;

    #[ORM\Column(length: 200)]
    private string $title;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description;

    #[ORM\Column(length: 200)]
    private string $venue;

    #[ORM\Column]
    private \DateTimeImmutable $startsAt;

    #[ORM\Column]
    private int $capacity;

    #[ORM\Column]
    private int $bookedSeats = 0;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    /** Set when the organizer calls the event off; it then can't be booked or edited. */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $cancelledAt = null;

    public function __construct(
        User $organizer,
        string $title,
        ?string $description,
        string $venue,
        \DateTimeImmutable $startsAt,
        int $capacity,
        \DateTimeImmutable $now,
    ) {
        self::assertValidCapacity($capacity);

        $this->organizer = $organizer;
        $this->title = $title;
        $this->description = $description;
        $this->venue = $venue;
        $this->startsAt = $startsAt;
        $this->capacity = $capacity;
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    /**
     * Replaces every editable field (PUT semantics).
     */
    public function update(
        string $title,
        ?string $description,
        string $venue,
        \DateTimeImmutable $startsAt,
        int $capacity,
        \DateTimeImmutable $now,
    ): void {
        if ($this->isCancelled()) {
            throw new BookingRuleViolation('This event is cancelled.');
        }
        self::assertValidCapacity($capacity);
        if ($capacity < $this->bookedSeats) {
            throw new BookingRuleViolation(\sprintf('Capacity cannot be reduced to %d: %d seats are already booked.', $capacity, $this->bookedSeats));
        }

        $this->title = $title;
        $this->description = $description;
        $this->venue = $venue;
        $this->startsAt = $startsAt;
        $this->capacity = $capacity;
        $this->updatedAt = $now;
    }

    /**
     * @throws BookingRuleViolation when fewer than $seats are left; nothing changes then
     */
    public function reserveSeats(int $seats): void
    {
        if ($seats < 1) {
            throw new \InvalidArgumentException('At least one seat must be reserved.');
        }
        if ($seats > $this->availableSeats()) {
            throw new BookingRuleViolation(\sprintf('Not enough seats available: requested %d, only %d left.', $seats, $this->availableSeats()));
        }

        $this->bookedSeats += $seats;
    }

    public function releaseSeats(int $seats): void
    {
        if ($seats < 1 || $seats > $this->bookedSeats) {
            // Only a bug can get here: a booking never holds more seats than were reserved.
            throw new \LogicException(\sprintf('Cannot release %d seats, only %d are booked.', $seats, $this->bookedSeats));
        }

        $this->bookedSeats -= $seats;
    }

    /**
     * Only marks the event; EventService cancels its bookings in the same transaction.
     */
    public function cancel(\DateTimeImmutable $now): void
    {
        if ($this->isCancelled()) {
            throw new BookingRuleViolation('This event is already cancelled.');
        }
        if ($this->hasStarted($now)) {
            throw new BookingRuleViolation('This event has already started.');
        }

        $this->cancelledAt = $now;
        $this->updatedAt = $now;
    }

    public function isCancelled(): bool
    {
        return null !== $this->cancelledAt;
    }

    public function hasStarted(\DateTimeImmutable $now): bool
    {
        return $this->startsAt <= $now;
    }

    public function isOrganizedBy(User $user): bool
    {
        return null !== $user->getId() && $this->organizer->getId() === $user->getId();
    }

    public function availableSeats(): int
    {
        return $this->capacity - $this->bookedSeats;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrganizer(): User
    {
        return $this->organizer;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getVenue(): string
    {
        return $this->venue;
    }

    public function getStartsAt(): \DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function getCapacity(): int
    {
        return $this->capacity;
    }

    public function getBookedSeats(): int
    {
        return $this->bookedSeats;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getCancelledAt(): ?\DateTimeImmutable
    {
        return $this->cancelledAt;
    }

    private static function assertValidCapacity(int $capacity): void
    {
        if ($capacity < 1) {
            throw new \InvalidArgumentException('Capacity must be at least 1.');
        }
    }
}
