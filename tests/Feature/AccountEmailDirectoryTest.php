<?php

namespace Tests\Feature;

use App\Game\Repositories\SqlServerAccountEmailDirectory;
use App\Marketing\MarketingAudienceMember;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

/**
 * Verifies which game accounts the marketing audience is read from.
 */
final class AccountEmailDirectoryTest extends TestCase
{
    /**
     * Uses a throwaway game database with the MEMB_INFO columns the directory reads.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.connections.game', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $this->app->make(DatabaseManager::class)->purge('game');
        $game = $this->app->make(DatabaseManager::class)->connection('game');
        $game->getSchemaBuilder()->create('MEMB_INFO', function (Blueprint $table): void {
            $table->string('memb___id', 10)->primary();
            $table->string('mail_addr', 50)->nullable();
            $table->char('bloc_code', 1);
        });
        $game->table('MEMB_INFO')->insert([
            ['memb___id' => 'active2', 'mail_addr' => ' two@example.com ', 'bloc_code' => '0'],
            ['memb___id' => 'active1', 'mail_addr' => 'one@example.com', 'bloc_code' => '0'],
            ['memb___id' => 'pending', 'mail_addr' => 'pending@example.com', 'bloc_code' => '1'],
            ['memb___id' => 'noemail', 'mail_addr' => null, 'bloc_code' => '0'],
            ['memb___id' => 'blank', 'mail_addr' => '', 'bloc_code' => '0'],
        ]);
    }

    /**
     * Confirms blocked accounts and accounts without an address are left out.
     */
    public function test_directory_lists_only_active_accounts_with_an_address(): void
    {
        $directory = $this->app->make(SqlServerAccountEmailDirectory::class);
        $chunks = [];

        $directory->eachActiveAccount(1, function (array $members) use (&$chunks): void {
            $chunks[] = array_map(
                fn (MarketingAudienceMember $member): string => $member->accountId.'='.$member->email,
                $members,
            );
        });

        $this->assertSame([['active1=one@example.com'], ['active2=two@example.com']], $chunks);
        $this->assertSame(2, $directory->countActiveAccounts());
    }
}
