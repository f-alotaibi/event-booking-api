<?php

declare(strict_types=1);

namespace App\Dto\Response;

final readonly class EventPage
{
    /**
     * @param list<EventView> $items
     */
    public function __construct(
        public array $items,
        public int $page,
        public int $limit,
        public int $total,
    ) {
    }
}
