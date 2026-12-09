<?php

namespace App\Game\Data;

/**
 * Carries one exact page of event standings and its SQL-derived totals.
 */
final readonly class EventRankingPage
{
    /**
     * Creates an immutable event ranking page.
     *
     * @param  list<EventRankingEntry>  $entries
     */
    public function __construct(
        public array $entries,
        public int $total,
        public int $page,
        public int $perPage,
        public int $lastPage,
    ) {}
}
