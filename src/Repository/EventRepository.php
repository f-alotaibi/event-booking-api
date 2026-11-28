<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Event>
 */
class EventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Event::class);
    }

    /**
     * One page of events, soonest first. The organizer is fetched in the same query,
     * so rendering the list doesn't run one extra query per event (N+1).
     *
     * @return array{items: list<Event>, total: int}
     */
    public function findPage(int $page, int $limit): array
    {
        $query = $this->createQueryBuilder('e')
            ->addSelect('o')
            ->join('e.organizer', 'o')
            ->orderBy('e.startsAt', \SortDirection::Ascending)
            ->addOrderBy('e.id', \SortDirection::Ascending)
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery();

        // A ManyToOne join never multiplies rows, so the cheaper single-query mode is safe.
        $paginator = new Paginator($query, fetchJoinCollection: false);

        return ['items' => iterator_to_array($paginator, false), 'total' => \count($paginator)];
    }
}
