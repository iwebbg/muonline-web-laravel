<?php

namespace App\Game\Data;

/**
 * Carries the first character on the server to reach one goal.
 */
final readonly class ServerFirstRecord
{
    /**
     * Creates an immutable server first.
     *
     * @param  bool  $characterExists  False when the character was deleted or renamed afterwards.
     * @param  string  $achievedAt  The database timestamp with its time zone.
     */
    public function __construct(
        public string $title,
        public string $name,
        public bool $characterExists,
        public int $credits,
        public string $achievedAt,
    ) {}
}
