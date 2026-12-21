<?php

namespace Tests\Support;

use App\Game\Contracts\WeeklyContestRepository;
use App\Game\Repositories\Interweb97d99iWeeklyContestRepository;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Game\Versions\Interweb97d99i\Interweb97d99iProfile;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;

/**
 * Prepares the game server's contest tables on an isolated connection.
 */
trait InteractsWithWeeklyContest
{
    /**
     * Selects the Interweb profile and creates its empty contest tables with three characters.
     */
    protected function prepareWeeklyContest(): void
    {
        config()->set('database.connections.game', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        config()->set('game.event_timezone', 'Europe/Sofia');
        $this->app->make(DatabaseManager::class)->purge('game');
        $this->app->singleton(GameVersionProfile::class, Interweb97d99iProfile::class);
        $this->app->bind(WeeklyContestRepository::class, Interweb97d99iWeeklyContestRepository::class);

        $connection = $this->contestConnection();
        $connection->statement('CREATE TABLE Character (AccountID TEXT, Name TEXT PRIMARY KEY)');
        $connection->statement('CREATE TABLE EventRankingWeek (CharacterName TEXT, AccountID TEXT, Event TEXT, Level INTEGER, Points INTEGER, Wins INTEGER, Plays INTEGER)');
        $connection->statement('CREATE TABLE WeeklyContest (Event TEXT PRIMARY KEY, StartedAt TEXT)');
        $connection->statement('CREATE TABLE WeeklyContestWinner (Id INTEGER PRIMARY KEY, Event TEXT, StartedAt TEXT, EndedAt TEXT, Rank INTEGER, CharacterName TEXT, AccountID TEXT, Points INTEGER, Wins INTEGER, Credits INTEGER)');
        $connection->statement('CREATE TABLE EventRankingHistory (Id INTEGER PRIMARY KEY, Event TEXT, Level INTEGER, CharacterName TEXT, AccountID TEXT, Points INTEGER, Wins INTEGER, Plays INTEGER, StartedAt TEXT, EndedAt TEXT)');
        $connection->statement('CREATE TABLE ServerFirst (Goal TEXT PRIMARY KEY, Title TEXT, CharacterName TEXT, AccountID TEXT, Credits INTEGER, AchievedAt TEXT)');

        foreach (['Alpha', 'Bravo', 'Charlie'] as $characterName) {
            $connection->table('Character')->insert(['AccountID' => 'secret'.$characterName, 'Name' => $characterName]);
        }
    }

    /**
     * Adds an event to this week's contest.
     */
    protected function chooseContestEvent(string $eventCode, string $startedAt = '2026-12-21 10:00:00+00'): void
    {
        $this->contestConnection()->table('WeeklyContest')->insert(['Event' => $eventCode, 'StartedAt' => $startedAt]);
    }

    /**
     * Records one character's result of the current week.
     */
    protected function recordWeekResult(
        string $characterName,
        string $eventCode,
        int $points,
        int $wins = 0,
        int $level = 0,
    ): void {
        $this->contestConnection()->table('EventRankingWeek')->insert([
            'CharacterName' => $characterName,
            'AccountID' => 'secret'.$characterName,
            'Event' => $eventCode,
            'Level' => $level,
            'Points' => $points,
            'Wins' => $wins,
            'Plays' => 1,
        ]);
    }

    /**
     * Records one paid place of a closed week.
     */
    protected function recordWinner(
        int $id,
        string $eventCode,
        string $endedAt,
        int $rank,
        string $characterName,
        int $credits,
    ): void {
        $this->contestConnection()->table('WeeklyContestWinner')->insert([
            'Id' => $id,
            'Event' => $eventCode,
            'StartedAt' => '2026-12-01 10:00:00+00',
            'EndedAt' => $endedAt,
            'Rank' => $rank,
            'CharacterName' => $characterName,
            'AccountID' => 'secret'.$characterName,
            'Points' => 100,
            'Wins' => 1,
            'Credits' => $credits,
        ]);
    }

    /**
     * Records one character's row in the kept table of a closed week.
     */
    protected function recordHistory(
        string $eventCode,
        string $endedAt,
        string $characterName,
        int $points,
        int $level = 0,
    ): void {
        $this->contestConnection()->table('EventRankingHistory')->insert([
            'Event' => $eventCode,
            'Level' => $level,
            'CharacterName' => $characterName,
            'AccountID' => 'secret'.$characterName,
            'Points' => $points,
            'Wins' => 1,
            'Plays' => 1,
            'StartedAt' => '2026-12-01 10:00:00+00',
            'EndedAt' => $endedAt,
        ]);
    }

    /**
     * Records the first character to reach a goal.
     */
    protected function recordServerFirst(string $goal, string $title, string $characterName, string $achievedAt): void
    {
        $this->contestConnection()->table('ServerFirst')->insert([
            'Goal' => $goal,
            'Title' => $title,
            'CharacterName' => $characterName,
            'AccountID' => 'secret'.$characterName,
            'Credits' => 50,
            'AchievedAt' => $achievedAt,
        ]);
    }

    /**
     * Returns the isolated game connection.
     */
    protected function contestConnection(): Connection
    {
        return $this->app->make(DatabaseManager::class)->connection('game');
    }
}
