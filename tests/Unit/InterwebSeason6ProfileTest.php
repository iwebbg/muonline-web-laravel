<?php

namespace Tests\Unit;

use App\Game\Contracts\AccountCredentialRepository;
use App\Game\Contracts\AccountPasswordRecoveryRepository;
use App\Game\Contracts\ItemSerialRepository;
use App\Game\Contracts\NativeCreditsRepository;
use App\Game\Repositories\MembCreditsRepository;
use App\Game\Repositories\Postgres97d99iItemSerialRepository;
use App\Game\Repositories\SqlServer97d99iAccountCredentialRepository;
use App\Game\Repositories\SqlServer97d99iAccountPasswordRecoveryRepository;
use App\Game\Versions\InterwebSeason6\InterwebSeason6Profile;
use App\Game\Versions\MuEmuSeason6\MuEmuSeason6Profile;
use App\Modules\ServerModule;
use PHPUnit\Framework\TestCase;

/**
 * Verifies what the Interweb Season 6 profile shares with MuEMU Season 6 and what it replaces.
 */
final class InterwebSeason6ProfileTest extends TestCase
{
    /**
     * Confirms the profile has its own key, the shared classes and the server's stat limit.
     */
    public function test_has_own_key_shared_classes_and_the_server_stat_limit(): void
    {
        $profile = new InterwebSeason6Profile;
        $darkLordStats = $profile->statsForClass(64);

        $this->assertSame('interweb_season_6', $profile->key());
        $this->assertCount(18, $profile->classes());
        $this->assertCount(5, $darkLordStats);

        foreach ($darkLordStats as $stat) {
            $this->assertSame(65_535, $stat->maximum);
        }

        foreach ((new MuEmuSeason6Profile)->statsForClass(64) as $stat) {
            $this->assertSame(65_000, $stat->maximum);
        }
    }

    /**
     * Confirms bcrypt account storage, the PostgreSQL serial and the shared Credits are bound.
     */
    public function test_binds_bcrypt_accounts_serials_and_shared_credits(): void
    {
        $bindings = (new InterwebSeason6Profile)->repositoryBindings();

        $this->assertSame(SqlServer97d99iAccountCredentialRepository::class, $bindings[AccountCredentialRepository::class]);
        $this->assertSame(SqlServer97d99iAccountPasswordRecoveryRepository::class, $bindings[AccountPasswordRecoveryRepository::class]);
        $this->assertSame(Postgres97d99iItemSerialRepository::class, $bindings[ItemSerialRepository::class]);
        $this->assertSame(MembCreditsRepository::class, $bindings[NativeCreditsRepository::class]);
    }

    /**
     * Confirms services the server's database role refuses are off here and still on for MuEMU.
     */
    public function test_declares_the_refused_services_as_unavailable(): void
    {
        $capabilities = (new InterwebSeason6Profile)->capabilities();
        $parentCapabilities = (new MuEmuSeason6Profile)->capabilities();

        $this->assertFalse($capabilities->characterRename);
        $this->assertFalse($capabilities->characterClassChange);
        $this->assertFalse($capabilities->characterVip);
        $this->assertNotContains(ServerModule::Vip, $capabilities->availableModules ?? []);
        $this->assertTrue($parentCapabilities->characterRename);
        $this->assertTrue($parentCapabilities->characterClassChange);
    }
}
