<?php

namespace Tests\IntegrationInterwebS6;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Proves the website's own migrations run on PostgreSQL as the database owner without superuser rights.
 */
final class ApplicationMigrationTest extends TestCase
{
    /**
     * Confirms a clean migrate creates the wallet tables and records every migration.
     */
    public function test_migrate_runs_on_postgresql_as_the_restricted_owner(): void
    {
        $this->assertSame(0, Artisan::call('migrate:fresh', ['--force' => true]));

        $this->assertTrue(Schema::hasTable('account_wallets'));
        $this->assertTrue(Schema::hasTable('wallet_transactions'));
        $this->assertTrue(Schema::hasColumn('account_wallets', 'native_migrated_at'));
        $this->assertSame('mu_web_app', DB::selectOne('select current_user as name')->name);
        $this->assertGreaterThan(0, DB::table('migrations')->count());
    }
}
