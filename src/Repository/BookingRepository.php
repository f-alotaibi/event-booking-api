<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Booking;
use App\Entity\Event;
use App\Entity\User;
use App\Enum\BookingStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Booking>
 */
class BookingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Booking::class);
    }

    /**
     * Seats $user currently holds for $event (confirmed bookings only).
     */
    public function countConfirmedSeats(Event $event, User $user): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COALESCE(SUM(b.seats), 0)')
            ->where('b.event = :event')
            ->andWhere('b.user = :user')
            ->andWhere('b.status = :status')
            ->setParameter('event', $event)
            ->setParameter('user', $user)
            ->setParameter('status', BookingStatus::Confirmed)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return list<Booking>
     */
    public function findConfirmedForEvent(Event $event): array
    {
        return $this->createQueryBuilder('b')
            ->addSelect('u')
            ->join('b.user', 'u')
            ->where('b.event = :event')
            ->andWhere('b.status = :status')
            ->setParameter('event', $event)
            ->setParameter('status', BookingStatus::Confirmed)
            ->getQuery()
            ->getResult();
    }

    /**
     * All of $user's bookings, cancelled ones included, newest first, with each
     * event fetched in the same query.
     *
     * @return list<Booking>
     */
    public function findForUser(User $user): array
    {
        return $this->createQueryBuilder('b')
            ->addSelect('e')
            ->join('b.event', 'e')
            ->where('b.user = :user')
            ->setParameter('user', $user)
            ->orderBy('b.createdAt', \SortDirection::Descending)
            ->addOrderBy('b.id', \SortDirection::Descending)
            ->getQuery()
            ->getResult();
    }
}
