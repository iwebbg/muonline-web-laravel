<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\HallOfFameEntry;
use App\Models\HallOfFamePeriod;
use App\Models\HallOfFameRevision;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Verifies the audited Hall of Fame administration and its public surfaces.
 */
final class HallOfFameTest extends TestCase
{
    use LazilyRefreshDatabase;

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
                'heroes' => "Alpha\nBravo\n\nCharlie",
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
        $valid = ['dateFrom' => '2026-12-01', 'dateTo' => '2026-12-07', 'heroes' => 'Alpha'];

        foreach ([
            [...$valid, 'heroes' => "Alpha\nalpha"],
            [...$valid, 'heroes' => 'bad name!'],
            [...$valid, 'heroes' => "\n"],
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
                'heroes' => "Delta\nEcho",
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
        $this->get('/')->assertOk()->assertDontSee('Hell of Frame');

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
            ->assertSee('Hell of Frame (01.12.2026 - 07.12.2026)')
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
}
