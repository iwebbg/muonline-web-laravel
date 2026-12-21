<?php

namespace Tests\Feature;

use App\Models\WebsiteSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\View as ViewFacade;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Verifies the ranking panels on the Noria home page.
 */
final class NoriaRankingsTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Confirms a new server without ranked entries still shows both scenes and explains the empty tables.
     */
    #[TestWith(['en', 'No characters in the rankings yet.', 'No guilds in the rankings yet.'])]
    #[TestWith(['bg', 'Още няма герои в класацията.', 'Още няма гилдии в класацията.'])]
    public function test_empty_rankings_keep_their_scenes_and_explain_the_state(
        string $locale,
        string $expectedPlayersMessage,
        string $expectedGuildsMessage,
    ): void {
        WebsiteSetting::query()->create(['theme_slug' => 'noria']);
        ViewFacade::composer('home', function (View $view): void {
            $view->with('rankings', ['players' => [], 'guilds' => []]);
        });

        $this->withSession(['locale' => $locale])
            ->get('/')
            ->assertOk()
            ->assertSee('themes/noria/top-players.webp', false)
            ->assertSee('themes/noria/top-guilds.webp', false)
            ->assertSee($expectedPlayersMessage)
            ->assertSee($expectedGuildsMessage);
    }

    /**
     * Confirms the empty messages disappear once players and guilds are ranked.
     */
    public function test_ranked_entries_replace_the_empty_messages(): void
    {
        WebsiteSetting::query()->create(['theme_slug' => 'noria']);

        $this->get('/')
            ->assertOk()
            ->assertSee('KoPeH')
            ->assertDontSee('No characters in the rankings yet.')
            ->assertDontSee('No guilds in the rankings yet.');
    }
}
