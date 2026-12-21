<?php

namespace App\Game\Data;

/**
 * Carries one paid place of a closed contest week.
 */
final readonly class ContestWin
{
    /**
     * Creates an immutable paid place.
     *
     * @param  int  $id  The winner row; the first place's row also identifies the week in public addresses.
     * @param  string  $eventCode  The server's event code, such as BC.
     * @param  string  $startedAt  The database timestamp with its time zone.
     * @param  string  $endedAt  The exact database timestamp, which together with the event identifies the week.
     * @param  bool  $characterExists  False when the character was deleted or renamed after the week was closed.
     */
    public function __construct(
        public int $id,
        public string $eventCode,
        public string $startedAt,
        public string $endedAt,
        public int $rank,
        public string $name,
        public bool $characterExists,
        public int $points,
        public int $wins,
        public int $credits,
    ) {}
}
