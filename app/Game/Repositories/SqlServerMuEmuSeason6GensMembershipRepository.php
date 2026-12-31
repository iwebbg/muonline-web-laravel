<?php

namespace App\Game\Repositories;

use App\Database\GameTextQuery;
use App\Game\Contracts\GensMembershipRepository;
use App\Game\Data\GensFamily;
use App\Game\Data\GensMembership;
use App\Game\Data\GensRankingEntry;
use App\Game\Data\GensRankingPage;
use App\Game\Data\GensRankingQuery;
use App\Game\Versions\Contracts\GameVersionProfile;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Query\Builder;
use stdClass;

/**
 * Reads standard Gens membership and contribution from the MuEMU Season 6 schema.
 */
readonly class SqlServerMuEmuSeason6GensMembershipRepository implements GensMembershipRepository
{
    /**
     * Creates the adapter with the configured game database manager.
     */
    public function __construct(
        private DatabaseManager $database,
        private GameVersionProfile $versionProfile,
    ) {}

    /**
     * Returns only Gens memberships belonging to the supplied account.
     *
     * Rank follows the server function: contribution below 10,000 remains
     * unranked, while higher contributors receive a dense family rank.
     *
     * @return array<string, GensMembership>
     */
    public function forAccount(string $accountId): array
    {
        $rows = $this->database
            ->connection('game')
            ->table('Character as characters')
            ->joinSub($this->rankedMembershipQuery('game'), 'gens', function ($join): void {
                $join->on('gens.character_name', '=', 'characters.Name');
            })
            ->where('characters.AccountID', $accountId)
            ->orderBy('characters.Name')
            ->get([
                'characters.Name as character_name',
                'gens.family',
                'gens.contribution',
                'gens.gens_rank',
            ]);
        $membershipsByCharacter = [];

        foreach ($rows as $row) {
            $membership = $this->membershipFromRow($row);

            if ($membership === null) {
                continue;
            }

            $membershipsByCharacter[$membership->characterName] = $membership;
        }

        return $membershipsByCharacter;
    }

    /**
     * Returns one public Gens membership from the ranking database.
     */
    public function forCharacter(string $characterName): ?GensMembership
    {
        $connectionName = (string) config('game.database_connections.rankings', 'game');
        $query = $this->database
            ->connection($connectionName)
            ->query()
            ->fromSub($this->rankedMembershipQuery($connectionName), 'gens');
        GameTextQuery::whereNameEquals($query, 'character_name', $characterName);
        $row = $query->first();

        return $row instanceof stdClass ? $this->membershipFromRow($row) : null;
    }

    /**
     * Returns public Gens standings ordered by contribution across both families.
     */
    public function rankings(GensRankingQuery $query): GensRankingPage
    {
        $connectionName = (string) config('game.database_connections.rankings', 'game');
        $builder = $this->database
            ->connection($connectionName)
            ->table('Character as characters')
            ->joinSub($this->rankedMembershipQuery($connectionName), 'gens', function ($join): void {
                $join->on('gens.character_name', '=', 'characters.Name');
            })
            ->leftJoin('MEMB_STAT as account_status', 'characters.AccountID', '=', 'account_status.memb___id')
            ->whereIn('gens.family', [1, 2]);

        if ($query->search !== '') {
            GameTextQuery::whereContains($builder, 'characters.Name', $query->search);
        }

        $total = (int) (clone $builder)->count('characters.Name');
        GameTextQuery::orderByDescending($builder, 'gens.contribution');
        $rows = $builder
            ->orderBy('characters.Name')
            ->offset(($query->page - 1) * $query->perPage)
            ->limit($query->perPage)
            ->get([
                'characters.Name as character_name',
                'characters.Class as class_code',
                'gens.family',
                'gens.contribution',
                'gens.gens_rank',
                'account_status.ConnectStat as connect_stat',
            ]);
        $entries = [];

        foreach ($rows as $row) {
            $family = GensFamily::fromDatabaseValue((int) $row->family);

            if ($family === null) {
                continue;
            }

            $classCode = (int) $row->class_code;
            $classDefinition = $this->versionProfile->classForCode($classCode);
            $entries[] = new GensRankingEntry(
                name: (string) $row->character_name,
                classCode: $classCode,
                className: $classDefinition?->name ?? sprintf('Unknown class (%d)', $classCode),
                classAbbreviation: $classDefinition?->abbreviation ?? '??',
                image: $classDefinition?->image ?? '/images/characters/muonline-web-dark-knight.png',
                family: $family,
                contribution: max(0, (int) $row->contribution),
                familyRank: max(0, (int) $row->gens_rank),
                online: (int) ($row->connect_stat ?? 0) === 1,
            );
        }

        return new GensRankingPage(
            entries: $entries,
            total: $total,
            page: $query->page,
            perPage: $query->perPage,
            lastPage: max(1, (int) ceil($total / $query->perPage)),
        );
    }

    /**
     * Builds the family-partitioned rank source before account ownership filtering.
     */
    private function rankedMembershipQuery(string $connectionName): Builder
    {
        $connection = $this->database->connection($connectionName);
        $grammar = $connection->getQueryGrammar();

        return $connection
            ->table('Gens_Rank')
            ->select([
                'Name as character_name',
                'Family as family',
                'Contribution as contribution',
            ])
            ->selectRaw($this->rankExpression($grammar->wrap('Family'), $grammar->wrap('Contribution')).' as gens_rank');
    }

    /**
     * Returns the SQL of a member's place in the family, from two column names already quoted for the driver.
     */
    protected function rankExpression(string $familyColumn, string $contributionColumn): string
    {
        return "CASE WHEN {$contributionColumn} > 9999 "
            ."THEN DENSE_RANK() OVER (PARTITION BY {$familyColumn} ORDER BY {$contributionColumn} DESC) "
            .'ELSE 0 END';
    }

    /**
     * Maps one verified ranked row and rejects non-standard family codes.
     */
    private function membershipFromRow(stdClass $row): ?GensMembership
    {
        $family = GensFamily::fromDatabaseValue((int) $row->family);

        if ($family === null) {
            return null;
        }

        return new GensMembership(
            characterName: (string) $row->character_name,
            family: $family,
            contribution: max(0, (int) $row->contribution),
            rank: max(0, (int) $row->gens_rank),
        );
    }
}
