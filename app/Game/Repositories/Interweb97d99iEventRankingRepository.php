<?php

namespace App\Game\Repositories;

use App\Game\Contracts\EventRankingRepository;
use App\Game\Data\EventRankingEntry;
use App\Game\Data\EventRankingPage;
use App\Game\Data\EventRankingQuery;
use App\Game\Versions\Contracts\GameVersionProfile;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Query\Builder;
use stdClass;

/**
 * Reads the Interweb server's public."EventRanking" table, one row per character, event and level.
 */
final readonly class Interweb97d99iEventRankingRepository implements EventRankingRepository
{
    /**
     * Creates the repository with the ranking connection and the class catalog for portraits.
     */
    public function __construct(
        private DatabaseManager $database,
        private GameVersionProfile $versionProfile,
    ) {}

    /**
     * Returns characters ordered by wins, then points, adding up all levels unless one is chosen.
     */
    public function rankings(EventRankingQuery $query): EventRankingPage
    {
        $builder = $this->baseQuery($query);
        $total = (int) (clone $builder)
            ->distinct()
            ->count('events.CharacterName');
        $rows = $builder
            ->groupBy('events.CharacterName', 'characters.Class', 'account_status.ConnectStat')
            ->orderByRaw('SUM("events"."Wins") DESC')
            ->orderByRaw('SUM("events"."Points") DESC')
            ->orderBy('events.CharacterName')
            ->offset(($query->page - 1) * $query->perPage)
            ->limit($query->perPage)
            ->selectRaw('"events"."CharacterName" as name')
            ->selectRaw('"characters"."Class" as class_code')
            ->selectRaw('"account_status"."ConnectStat" as connect_stat')
            ->selectRaw('SUM("events"."Wins") as wins')
            ->selectRaw('SUM("events"."Points") as points')
            ->selectRaw('SUM("events"."Plays") as plays')
            ->get();
        $entries = [];

        foreach ($rows as $row) {
            $entries[] = $this->entry($row);
        }

        return new EventRankingPage(
            entries: $entries,
            total: $total,
            page: $query->page,
            perPage: $query->perPage,
            lastPage: max(1, (int) ceil($total / $query->perPage)),
        );
    }

    /**
     * Builds the filtered row set shared by the page and its total.
     */
    private function baseQuery(EventRankingQuery $query): Builder
    {
        $connection = $this->database->connection($this->rankingConnectionName());
        $builder = $connection
            ->table('EventRanking as events')
            ->join('Character as characters', 'characters.Name', '=', 'events.CharacterName')
            ->leftJoin('MEMB_STAT as account_status', 'characters.AccountID', '=', 'account_status.memb___id')
            ->where('events.Event', $query->event->value);

        if ($query->level !== null) {
            $builder->where('events.Level', $query->level);
        }

        if ($query->search !== '') {
            $operator = $connection->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $builder->where('events.CharacterName', $operator, '%'.$query->search.'%');
        }

        if ($query->onlineOnly) {
            $builder->where('account_status.ConnectStat', 1);
        }

        return $builder;
    }

    /**
     * Maps one aggregated row into the version-neutral entry with its class portrait.
     */
    private function entry(stdClass $row): EventRankingEntry
    {
        $classCode = (int) $row->class_code;
        $classDefinition = $this->versionProfile->classForCode($classCode);

        return new EventRankingEntry(
            name: (string) $row->name,
            classCode: $classCode,
            className: $classDefinition?->name ?? sprintf('Unknown class (%d)', $classCode),
            classAbbreviation: $classDefinition?->abbreviation ?? '??',
            image: $classDefinition?->image ?? '/images/characters/muonline-web-dark-knight.png',
            wins: (int) $row->wins,
            points: (int) $row->points,
            plays: (int) $row->plays,
            online: (int) ($row->connect_stat ?? 0) === 1,
        );
    }

    /**
     * Returns the public ranking connection name, defaulting to the game connection.
     */
    private function rankingConnectionName(): string
    {
        $connectionName = (string) config('game.database_connections.rankings', 'game');

        return $connectionName === '' ? 'game' : $connectionName;
    }
}
