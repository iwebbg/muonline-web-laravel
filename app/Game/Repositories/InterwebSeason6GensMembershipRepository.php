<?php

namespace App\Game\Repositories;

/**
 * Reads Gens standings with the places the Interweb Season 6 server itself gives.
 *
 * Every member has a place, from the first point on, and equal contributions share one place with a gap after it.
 */
final readonly class InterwebSeason6GensMembershipRepository extends SqlServerMuEmuSeason6GensMembershipRepository
{
    /**
     * Returns the server's own ranking expression from its data server.
     */
    protected function rankExpression(string $familyColumn, string $contributionColumn): string
    {
        return "RANK() OVER (PARTITION BY {$familyColumn} ORDER BY COALESCE({$contributionColumn}, 0) DESC)";
    }
}
