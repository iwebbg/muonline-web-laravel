<?php

namespace Tests\Unit;

use App\Game\Contracts\ItemSerialRepository;
use App\Game\Contracts\NativeCreditsRepository;
use App\Game\Contracts\RealmReadRepository;
use App\Game\Repositories\MembCreditsRepository;
use App\Game\Repositories\Postgres97d99iItemSerialRepository;
use App\Game\Repositories\SqlServer97d99iRealmReadRepository;
use App\Game\Versions\Interweb97d99i\Interweb97d99iProfile;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the PostgreSQL Interweb profile reuses 97d+99i rules with its own serial source.
 */
final class Interweb97d99iProfileTest extends TestCase
{
    /**
     * Confirms the profile has its own stable key and the 97d+99i classes.
     */
    public function test_has_own_key_and_shared_class_rules(): void
    {
        $profile = new Interweb97d99iProfile;

        $this->assertSame('interweb_97d99i', $profile->key());
        $this->assertCount(7, $profile->classes());
        $this->assertSame('Magic Gladiator', $profile->classForCode(48)?->name);
    }

    /**
     * Confirms item serials use the PostgreSQL function while other adapters are shared.
     */
    public function test_binds_postgres_serial_and_shared_adapters(): void
    {
        $bindings = (new Interweb97d99iProfile)->repositoryBindings();

        $this->assertSame(Postgres97d99iItemSerialRepository::class, $bindings[ItemSerialRepository::class]);
        $this->assertSame(SqlServer97d99iRealmReadRepository::class, $bindings[RealmReadRepository::class]);
        $this->assertSame(MembCreditsRepository::class, $bindings[NativeCreditsRepository::class]);
    }

    /**
     * Confirms Credits are game-owned and objects are named in the public schema.
     */
    public function test_uses_game_credits_and_public_schema(): void
    {
        $profile = new Interweb97d99iProfile;

        $this->assertTrue($profile->capabilities()->nativeCredits);
        $this->assertArrayHasKey('MEMB_CREDITS', $profile->requiredDatabaseSchema());
        $this->assertArrayHasKey('public.MEMB_CREDITS', $profile->databaseObjectPermissions());
        $this->assertArrayNotHasKey('dbo.MEMB_CREDITS', $profile->databaseObjectPermissions());
    }
}
