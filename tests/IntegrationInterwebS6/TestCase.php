<?php

namespace Tests\IntegrationInterwebS6;

use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use PDO;
use RuntimeException;

/**
 * Boots the website against a disposable PostgreSQL 18 as the restricted roles, never as their owner.
 *
 * Fixtures are written through a separate owner connection that only the test class can reach, so a
 * passing test proves the restricted roles are enough for the code path under test.
 */
abstract class TestCase extends BaseTestCase
{
    private static ?PDO $owner = null;

    /**
     * Refuses to run unless both runtime connections are the restricted, non-superuser roles.
     */
    public function createApplication(): Application
    {
        $application = parent::createApplication();
        $game = $application['config']->get('database.connections.game', []);

        if (($game['driver'] ?? null) !== 'pgsql'
            || ($game['host'] ?? null) !== 'postgres-test'
            || ($game['username'] ?? null) !== 'mu_web_game') {
            throw new RuntimeException('Refusing to run outside the disposable PostgreSQL service as mu_web_game.');
        }

        if ($application['config']->get('game.profile.key') !== 'interweb_season_6') {
            throw new RuntimeException('The Interweb Season 6 integration suite requires the interweb_season_6 profile.');
        }

        $manager = $application->make(DatabaseManager::class);

        foreach (['game', 'pgsql'] as $name) {
            $role = $manager->connection($name)->selectOne(
                'select current_user as name, (select rolsuper from pg_roles where rolname = current_user) as superuser',
            );

            if ($role->superuser) {
                throw new RuntimeException("The {$name} connection must not be a superuser.");
            }
        }

        return $application;
    }

    /**
     * Returns the website's restricted game connection.
     */
    protected function game(): Connection
    {
        return $this->app->make(DatabaseManager::class)->connection('game');
    }

    /**
     * Returns the owner connection used only to prepare fixtures in the game database.
     */
    protected function owner(?string $database = null): PDO
    {
        if ($database !== null) {
            return $this->openOwner($database);
        }

        return self::$owner ??= $this->openOwner('MuOnline');
    }

    /**
     * Removes every row the tests may have created, in a way the restricted role could not.
     */
    protected function cleanGameTables(): void
    {
        $this->owner()->exec(
            'TRUNCATE public."Character", public."MEMB_INFO", public."MEMB_STAT", public."MEMB_CREDITS", '
            .'public."Warehouse", public."ExtWarehouse", public."AccountCharacter", public."Guild", '
            .'public."GuildMember", public."MuCastle_DATA", public."MasterSkillTree", public."Gens_Rank", '
            .'public."CashShopData", mu_runtime.coin_events, mu_runtime.web_coin_receipts, '
            .'public."LuckyCoin", public."EventRanking", public."EventRankingWeek", public."EventRankingHistory", '
            .'public."WeeklyContest", public."WeeklyContestWinner", public."ServerFirst" CASCADE',
        );
    }

    /**
     * Inserts one online-or-offline account with a stored password value and returns its identifier.
     */
    protected function seedAccount(string $accountId, string $storedPassword, int $connectStat = 0): string
    {
        $statement = $this->owner()->prepare(
            'INSERT INTO public."MEMB_INFO" (memb___id, memb__pwd, memb_name, sno__numb, mail_addr, bloc_code, ctl1_code) '
            ."VALUES (?, ?, ?, '1111111111111', 'p@example.com', '0', '0')",
        );
        $statement->execute([$accountId, $storedPassword, $accountId]);
        $this->owner()->prepare('INSERT INTO public."MEMB_STAT" (memb___id, "ConnectStat") VALUES (?, ?)')
            ->execute([$accountId, $connectStat]);

        return $accountId;
    }

    /**
     * Opens one superuser connection to a named database of the disposable server.
     */
    private function openOwner(string $database): PDO
    {
        $connection = new PDO(
            "pgsql:host=postgres-test;port=5432;dbname={$database}",
            'postgres',
            (string) getenv('INTEGRATION_PG_OWNER_PASSWORD'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );
        $connection->exec("SET TIME ZONE 'UTC'");

        return $connection;
    }

    /**
     * Inserts one row through the owner connection, sending binary values as hexadecimal text.
     *
     * @param  array<string, int|string|null>  $values
     * @param  array<string, string|null>  $binaryValues
     */
    protected function seedRow(string $table, array $values, array $binaryValues = []): void
    {
        $columns = [];
        $placeholders = [];
        $bindings = [];

        foreach ($values as $column => $value) {
            $columns[] = '"'.$column.'"';
            $placeholders[] = '?';
            $bindings[] = $value;
        }

        foreach ($binaryValues as $column => $value) {
            $columns[] = '"'.$column.'"';
            $placeholders[] = "decode(?, 'hex')";
            $bindings[] = $value === null ? null : bin2hex($value);
        }

        $statement = $this->owner()->prepare(
            'INSERT INTO public."'.$table.'" ('.implode(', ', $columns).') VALUES ('.implode(', ', $placeholders).')',
        );
        $statement->execute($bindings);
    }
}
