<?php

namespace App\Game\Repositories;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Reads Castle Siege state of the Interweb Season 6 server, which stores its dates in UTC.
 */
final readonly class InterwebSeason6CastleSiegeReadRepository extends SqlServerMuEmuSeason6CastleSiegeReadRepository
{
    /**
     * Reads a stored date as UTC and returns the same moment in the realm timezone.
     */
    protected function dateTime(mixed $value, DateTimeZone $timezone): ?DateTimeImmutable
    {
        $storedAt = parent::dateTime($value, new DateTimeZone('UTC'));

        return $storedAt?->setTimezone($timezone);
    }
}
