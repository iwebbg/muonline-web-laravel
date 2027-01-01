<?php

namespace Tests\IntegrationInterwebS6;

use App\Game\Versions\InterwebSeason6\InterwebSeason6Profile;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Proves the website's role holds exactly the rights the profile documents, as the server's grants.sql gives them.
 */
final class RolePrivilegesTest extends TestCase
{
    /**
     * Confirms every right in the database is listed by the profile, and every listed right exists.
     */
    public function test_profile_lists_exactly_the_rights_of_the_role(): void
    {
        $expected = [];

        foreach ((new InterwebSeason6Profile)->databaseObjectPermissions() as $object => $permissions) {
            $name = substr($object, strlen('public.'));

            foreach ($permissions as $permission) {
                $expected[] = $name.':'.$permission;
            }
        }

        $granted = array_merge($this->tableRights(), $this->columnRights(), $this->functionRights());

        sort($expected);
        sort($granted);

        $this->assertSame($expected, $granted);
    }

    /**
     * Confirms the schema and serial checks of the operator's diagnosis pass for this server.
     */
    public function test_game_doctor_accepts_the_server_schema(): void
    {
        config()->set('database.connections.game.readonly', true);
        config()->set('game.writes_enabled', false);

        $this->assertSame(0, Artisan::call('game:doctor'), Artisan::output());
    }

    /**
     * Confirms the statements behind the hidden services are refused by the database too.
     */
    #[DataProvider('forbiddenStatements')]
    public function test_database_refuses_forbidden_statements(string $statement): void
    {
        try {
            $this->game()->statement($statement);
            $this->fail('The database accepted: '.$statement);
        } catch (QueryException $exception) {
            $this->assertSame('42501', $exception->errorInfo[0] ?? null);
        }
    }

    /**
     * Lists writes and reads the website must never be able to make.
     *
     * @return array<string, array{string}>
     */
    public static function forbiddenStatements(): array
    {
        return [
            'delete a character' => ['DELETE FROM "Character"'],
            'rename a character' => ['UPDATE "Character" SET "Name" = \'Other\''],
            'change a class' => ['UPDATE "Character" SET "Class" = 0'],
            'sell VIP' => ['UPDATE "MEMB_INFO" SET "AccountLevel" = 3'],
            'write coins' => ['UPDATE "CashShopData" SET "WCoinC" = 9'],
            'read coin receipts' => ['SELECT * FROM mu_runtime.web_coin_receipts'],
            'write coin events' => ['DELETE FROM mu_runtime.coin_events'],
            'write a guild' => ['UPDATE "Guild" SET "G_Master" = \'Other\''],
            'read sessions' => ['SELECT * FROM mu_runtime.session_leases'],
        ];
    }

    /**
     * Reads whole-table rights of the game role.
     *
     * @return list<string>
     */
    private function tableRights(): array
    {
        return $this->owner()->query(
            "select table_name || ':' || privilege_type from information_schema.role_table_grants where grantee = 'mu_web_game'",
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Reads rights given on single columns, leaving out those that only repeat a whole-table right.
     *
     * @return list<string>
     */
    private function columnRights(): array
    {
        return $this->owner()->query(
            "select c.table_name || ':' || c.privilege_type || '(' || c.column_name || ')' "
            ."from information_schema.role_column_grants c where c.grantee = 'mu_web_game' and not exists ("
            .'select 1 from information_schema.role_table_grants t where t.grantee = c.grantee '
            .'and t.table_schema = c.table_schema and t.table_name = c.table_name and t.privilege_type = c.privilege_type)',
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Reads the functions the game role may execute by its own right.
     *
     * @return list<string>
     */
    private function functionRights(): array
    {
        return $this->owner()->query(
            "select routine_name || ':EXECUTE' from information_schema.role_routine_grants "
            ."where grantee = 'mu_web_game'",
        )->fetchAll(PDO::FETCH_COLUMN);
    }
}
