<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\HallOfFameEntry;
use App\Models\HallOfFamePeriod;
use App\Models\HallOfFameRevision;
use Illuminate\Database\DatabaseManager;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Verifies the audited Hall of Fame administration and its public surfaces.
 */
final class HallOfFameTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Creates an isolated game database holding the characters the tests may pick.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.connections.game', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
            'readonly' => false,
        ]);

        $database = $this->app->make(DatabaseManager::class);

        $database->purge('game');

        $connection = $database->connection('game');

        $connection->statement('CREATE TABLE MEMB_STAT (memb___id TEXT PRIMARY KEY, ConnectStat INTEGER NULL)');
        $connection->statement(
            'CREATE TABLE Character ('
            .'AccountID TEXT NOT NULL, Name TEXT PRIMARY KEY, Class INTEGER NOT NULL, cLevel INTEGER NOT NULL, '
            .'LevelUpPoint INTEGER NOT NULL, Strength INTEGER NOT NULL, Dexterity INTEGER NOT NULL, '
            .'Vitality INTEGER NOT NULL, Energy INTEGER NOT NULL, PkLevel INTEGER NOT NULL, '
            .'PkCount INTEGER NOT NULL, PkTime INTEGER NOT NULL, Money INTEGER NOT NULL, '
            .'Resets INTEGER NOT NULL, GrandResets INTEGER NOT NULL, IsVip INTEGER NOT NULL DEFAULT 0, VipExpirationTime INTEGER NOT NULL DEFAULT 0)',
        );

        foreach (['Alpha', 'Bravo', 'Charlie', 'Delta', 'Echo'] as $name) {
            $connection->table('Character')->insert([
                'AccountID' => 'owner_'.$name, 'Name' => $name, 'Class' => 0, 'cLevel' => 1,
                'LevelUpPoint' => 0, 'Strength' => 1, 'Dexterity' => 1, 'Vitality' => 1, 'Energy' => 1,
                'PkLevel' => 3, 'PkCount' => 0, 'PkTime' => 0, 'Money' => 0, 'Resets' => 0, 'GrandResets' => 0,
            ]);
        }
    }

    /**
     * Confirms an administrator stores heroes in submitted order with an audit revision.
     */
    public function test_administrator_creates_period_with_ordered_heroes_and_audit(): void
    {
        $administrator = Administrator::factory()->create();

        $this
            ->actingAs($administrator, 'admin')
            ->post('/admin/content/hall-of-fame', [
                'dateFrom' => '2026-12-01',
                'dateTo' => '2026-12-07',
                'heroes' => ['Alpha', 'Bravo', 'Charlie'],
            ])
            ->assertSessionHasNoErrors();

        $period = HallOfFamePeriod::query()->sole();
        $positions = HallOfFameEntry::query()
            ->orderBy('position')
            ->pluck('character_name', 'position')
            ->all();
        $revision = HallOfFameRevision::query()->sole();

        $this->assertSame('2026-12-01', $period->date_from->toDateString());
        $this->assertSame([1 => 'Alpha', 2 => 'Bravo', 3 => 'Charlie'], $positions);
        $this->assertSame('created', $revision->action);
        $this->assertSame(['Alpha', 'Bravo', 'Charlie'], $revision->after_snapshot['heroes']);
        $this->assertSame($administrator->getKey(), $revision->changed_by_administrator_id);
    }

    /**
     * Confirms invalid names, duplicates and reversed dates are rejected without writes.
     */
    public function test_invalid_period_input_is_rejected(): void
    {
        $administrator = Administrator::factory()->create();
        $valid = ['dateFrom' => '2026-12-01', 'dateTo' => '2026-12-07', 'heroes' => ['Alpha']];

        foreach ([
            [...$valid, 'heroes' => ['Alpha', 'alpha']],
            [...$valid, 'heroes' => ['bad name!']],
            [...$valid, 'heroes' => ['NoSuchHero']],
            [...$valid, 'heroes' => []],
            [...$valid, 'dateTo' => '2026-11-30'],
        ] as $payload) {
            $this
                ->actingAs($administrator, 'admin')
                ->post('/admin/content/hall-of-fame', $payload)
                ->assertSessionHasErrors();
        }

        $this->assertSame(0, HallOfFamePeriod::query()->count());
    }

    /**
     * Confirms updating replaces heroes and deleting keeps the final state in the audit trail.
     */
    public function test_update_and_delete_are_audited(): void
    {
        $administrator = Administrator::factory()->create();
        $period = HallOfFamePeriod::factory()->create();

        $this->actingAs($administrator, 'admin')
            ->put('/admin/content/hall-of-fame/'.$period->getKey(), [
                'dateFrom' => '2026-12-01',
                'dateTo' => '2026-12-31',
                'heroes' => ['Delta', 'Echo'],
            ])
            ->assertSessionHasNoErrors();
        $this->actingAs($administrator, 'admin')
            ->delete('/admin/content/hall-of-fame/'.$period->getKey());

        $this->assertSame(0, HallOfFamePeriod::query()->count());
        $this->assertSame(0, HallOfFameEntry::query()->count());
        $this->assertSame(
            ['updated', 'deleted'],
            HallOfFameRevision::query()->orderBy('id')->pluck('action')->all(),
        );
        $this->assertSame(
            ['Delta', 'Echo'],
            HallOfFameRevision::query()->where('action', 'deleted')->sole()->before_snapshot['heroes'],
        );
    }

    /**
     * Confirms the home page stays clean until a period exists, then shows the dated heading.
     */
    public function test_home_shows_latest_period_only_when_one_exists(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Hall of Fame');

        $period = HallOfFamePeriod::factory()->create([
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-07',
        ]);
        HallOfFameEntry::query()->create([
            'hall_of_fame_period_id' => $period->getKey(),
            'position' => 1,
            'character_name' => 'Alpha',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Hall of Fame (01.12.2026 - 07.12.2026)')
            ->assertSee('Alpha');
    }

    /**
     * Confirms the ranking board lists periods and returns each period's heroes in order.
     */
    public function test_rankings_board_serves_selected_period(): void
    {
        $older = HallOfFamePeriod::factory()->create(['date_from' => '2026-11-01', 'date_to' => '2026-11-07']);
        $newer = HallOfFamePeriod::factory()->create(['date_from' => '2026-12-01', 'date_to' => '2026-12-07']);

        foreach (['Old1', 'Old2'] as $index => $name) {
            HallOfFameEntry::query()->create([
                'hall_of_fame_period_id' => $older->getKey(),
                'position' => $index + 1,
                'character_name' => $name,
            ]);
        }

        HallOfFameEntry::query()->create([
            'hall_of_fame_period_id' => $newer->getKey(),
            'position' => 1,
            'character_name' => 'New1',
        ]);

        $latest = $this->getJson('/rankings/data?board=hall_of_fame')->assertOk();
        $selected = $this->getJson('/rankings/data?board=hall_of_fame&period='.$older->getKey())->assertOk();

        $this->assertSame($newer->getKey(), $latest->json('period'));
        $this->assertSame(['New1'], array_column($latest->json('items'), 'name'));
        $this->assertSame(['Old1', 'Old2'], array_column($selected->json('items'), 'name'));
        $this->assertSame(
            ['01.12.2026 - 07.12.2026', '01.11.2026 - 07.11.2026'],
            array_column($latest->json('periods'), 'label'),
        );
    }

    /**
     * Confirms the board is unavailable until a period exists.
     */
    public function test_rankings_board_is_hidden_without_periods(): void
    {
        $this->getJson('/rankings/data?board=hall_of_fame')->assertUnprocessable();
    }

    /**
     * Confirms the hero picker suggests only real characters by name prefix.
     */
    public function test_character_search_suggests_real_characters(): void
    {
        $administrator = Administrator::factory()->create();

        $this
            ->actingAs($administrator, 'admin')
            ->getJson('/admin/content/hall-of-fame/characters?q=al')
            ->assertOk()
            ->assertExactJson(['names' => ['Alpha']]);
        $this
            ->actingAs($administrator, 'admin')
            ->getJson('/admin/content/hall-of-fame/characters?q=a')
            ->assertOk()
            ->assertExactJson(['names' => []]);
    }
}
