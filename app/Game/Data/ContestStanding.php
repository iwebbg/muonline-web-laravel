<?php

namespace App\Game\Data;

/**
 * Carries the current table of one event in this week's contest.
 */
final readonly class ContestStanding
{
    /**
     * Creates an immutable current contest table.
     *
     * @param  string  $eventCode  The server's event code, such as BC.
     * @param  string  $startedAt  The database timestamp with its time zone.
     * @param  list<ContestPlace>  $places
     */
    public function __construct(
        public string $eventCode,
        public string $startedAt,
        public array $places,
    ) {}
}
