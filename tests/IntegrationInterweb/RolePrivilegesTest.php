<?php

namespace Tests\IntegrationInterweb;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Proves the two bootstrap-created roles hold exactly the rights the website needs and no more.
 */
final class RolePrivilegesTest extends TestCase
{
    /**
     * Confirms neither role is a superuser or may create roles, databases or replicate.
     */
    public function test_roles_carry_no_administrative_attributes(): void
    {
        foreach (['mu_web_game', 'mu_web_app'] as $role) {
            $attributes = $this->owner()->query(
                "select rolsuper, rolcreaterole, rolcreatedb, rolreplication, rolbypassrls from pg_roles where rolname = '{$role}'",
            )->fetch(\PDO::FETCH_ASSOC);

            $this->assertSame(
                ['rolsuper' => false, 'rolcreaterole' => false, 'rolcreatedb' => false, 'rolreplication' => false, 'rolbypassrls' => false],
                $attributes,
                $role.' has an administrative attribute.',
            );
        }
    }

    /**
     * Confirms the application role owns only its own database and holds no right inside the game database.
     */
    public function test_application_role_is_confined_to_its_own_database(): void
    {
        $owned = $this->owner()->query(
            "select datname from pg_database where datdba = (select oid from pg_roles where rolname = 'mu_web_app')",
        )->fetchAll(\PDO::FETCH_COLUMN);

        $this->assertSame(['MuOnline_Web'], $owned);

        // PostgreSQL grants CONNECT to PUBLIC by default and the bootstrap must not revoke it on a server-owned
        // database, so the guarantee is that the role can read or change nothing inside the game database.
        $this->assertSame(0, (int) $this->owner()->query(
            "select count(*) from information_schema.role_table_grants where grantee = 'mu_web_app' and table_schema in ('public', 'mu_runtime', 'mu_admin')",
        )->fetchColumn());
        $this->assertFalse((bool) $this->owner()->query("select has_schema_privilege('mu_web_app', 'public', 'CREATE')")->fetchColumn());
        $this->assertFalse((bool) $this->owner()->query('select has_table_privilege(\'mu_web_app\', \'public."MEMB_INFO"\', \'SELECT\')')->fetchColumn());
    }

    /**
     * Confirms the game role cannot reach the application database or the server's private schemas.
     */
    public function test_game_role_cannot_reach_application_database_or_private_schemas(): void
    {
        $owner = $this->owner();

        $this->assertFalse((bool) $owner->query("select has_database_privilege('mu_web_game', 'MuOnline_Web', 'CONNECT')")->fetchColumn());
        $this->assertFalse((bool) $owner->query("select has_schema_privilege('mu_web_game', 'mu_admin', 'USAGE')")->fetchColumn());
        $this->assertFalse((bool) $owner->query("select has_schema_privilege('mu_web_game', 'public', 'CREATE')")->fetchColumn());
        $this->assertFalse((bool) $owner->query("select has_database_privilege('mu_web_game', 'MuOnline', 'CREATE')")->fetchColumn());
    }

    /**
     * Confirms writes exist only on the tables the repositories write and nowhere else.
     */
    public function test_game_role_writes_only_where_the_repositories_write(): void
    {
        $writable = $this->owner()->query(
            "select table_name || ':' || string_agg(privilege_type, ',' order by privilege_type) "
            ."from information_schema.role_table_grants where grantee = 'mu_web_game' and table_schema = 'public' "
            ."and privilege_type in ('INSERT','UPDATE','DELETE','TRUNCATE') group by table_name order by table_name",
        )->fetchAll(\PDO::FETCH_COLUMN);

        $this->assertSame([
            'Character:UPDATE',
            'MEMB_CREDITS:INSERT,UPDATE',
            'MEMB_INFO:INSERT,UPDATE',
            'OptionData:UPDATE',
            'VI_CURR_INFO:INSERT',
            'warehouse:UPDATE',
        ], $writable);

        $columnWrites = $this->owner()->query(
            "select table_name || '.' || column_name || ':' || privilege_type from information_schema.column_privileges "
            ."where grantee = 'mu_web_game' and table_schema = 'public' and privilege_type in ('INSERT','UPDATE') "
            ."and table_name = 'MEMB_STAT' order by 1",
        )->fetchAll(\PDO::FETCH_COLUMN);

        $this->assertSame(['MEMB_STAT.ServerName:UPDATE'], $columnWrites);
    }

    /**
     * Confirms an unlisted table such as the event ranking refuses a write at the database.
     */
    public function test_event_ranking_is_read_only_for_the_website(): void
    {
        $this->expectException(QueryException::class);

        DB::connection('game')->table('EventRanking')->insert([
            'CharacterName' => 'x', 'AccountID' => 'x', 'Event' => 'BC', 'Level' => 1,
        ]);
    }
}
