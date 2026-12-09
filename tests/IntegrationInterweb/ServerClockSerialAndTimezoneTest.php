<?php

namespace Tests\IntegrationInterweb;

use App\Game\Clocks\PostgresRealmClock;
use App\Game\Contracts\ItemSerialRepository;
use App\Game\Contracts\RealmClock;
use App\Game\Repositories\Postgres97d99iItemSerialRepository;

/**
 * Proves the server clock, the shared item-serial function and the UTC convention on a real PostgreSQL.
 */
final class ServerClockSerialAndTimezoneTest extends TestCase
{
    /**
     * Confirms the realm clock is the database's UTC instant, not the web server's.
     */
    public function test_realm_clock_returns_the_database_utc_time(): void
    {
        $clock = $this->app->make(RealmClock::class);
        $this->assertInstanceOf(PostgresRealmClock::class, $clock);

        $databaseNow = $this->owner()->query('select extract(epoch from now())')->fetchColumn();

        $this->assertEqualsWithDelta((float) $databaseNow, (float) $clock->now()->format('U.u'), 2.0);
        $this->assertSame('+00:00', $clock->now()->format('P'));
    }

    /**
     * Confirms the database session of both roles runs in UTC, as the server's data assume.
     */
    public function test_database_time_zone_is_utc(): void
    {
        $this->assertSame('UTC', $this->owner()->query('show timezone')->fetchColumn());
        $this->assertContains($this->game()->selectOne('show timezone')->TimeZone, ['UTC', 'Etc/UTC']);
    }

    /**
     * Confirms the restricted role can draw strictly increasing serials from the server's own function.
     */
    public function test_item_serials_come_from_the_server_function(): void
    {
        $repository = $this->app->make(ItemSerialRepository::class);
        $this->assertInstanceOf(Postgres97d99iItemSerialRepository::class, $repository);

        $first = $repository->nextSerial();
        $second = $repository->nextSerial();

        $this->assertGreaterThan(0, $first);
        $this->assertGreaterThan($first, $second);
    }
}
