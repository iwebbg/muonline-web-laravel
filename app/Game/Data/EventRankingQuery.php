<?php

namespace App\Game\Data;

use App\Game\Rankings\EventRankingEvent;

/**
 * Carries one validated public event leaderboard query into an adapter.
 */
final readonly class EventRankingQuery
{
    /**
     * Creates an immutable event ranking query; a null level adds up every level of the event.
     */
    public function __construct(
        public EventRankingEvent $event,
        public ?int $level,
        public int $page,
        public int $perPage,
        public string $search,
        public bool $onlineOnly,
    ) {}
}
