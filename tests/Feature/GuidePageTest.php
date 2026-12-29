<?php

namespace Tests\Feature;

use App\Admin\Authorization\AdministratorPermission;
use App\Content\NewsPostType;
use App\Models\Administrator;
use App\Models\NewsPost;
use App\Models\ResetProfile;
use App\Reset\ResetLevelTier;
use App\Reset\ResetProfileSettings;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Verifies guide publication boundaries, fallback content and administration.
 */
final class GuidePageTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Confirms the guide library includes guides but never cross-lists news.
     */
    public function test_guide_library_is_separate_from_realm_news(): void
    {
        NewsPost::factory()->published()->create([
            'slug' => 'realm-news',
            'title_en' => 'Realm news only',
        ]);
        NewsPost::factory()->guide()->published()->create([
            'slug' => 'reset-guide',
            'title_en' => 'Reset guide',
        ]);

        $this->get('/guides')
            ->assertOk()
            ->assertSee('Reset guide')
            ->assertDontSee('Realm news only');
        $this->get('/news')
            ->assertOk()
            ->assertSee('Realm news only')
            ->assertDontSee('Reset guide');
        $this->get('/guides/reset-guide')->assertOk();
        $this->get('/news/reset-guide')->assertNotFound();
    }

    /**
     * Confirms guides use English field fallback and escape stored markup.
     */
    public function test_bulgarian_guide_uses_safe_english_fallback(): void
    {
        NewsPost::factory()->guide()->published()->create([
            'slug' => 'safe-guide',
            'title_en' => 'English guide title',
            'title_bg' => 'Българско ръководство',
            'excerpt_en' => 'English guide summary.',
            'excerpt_bg' => null,
            'body_en' => '<script>alert("guide-xss")</script>',
            'body_bg' => null,
        ]);

        $response = $this
            ->withSession(['locale' => 'bg'])
            ->get('/guides/safe-guide');

        $response
            ->assertOk()
            ->assertSee('Българско ръководство')
            ->assertSee('English guide summary.')
            ->assertDontSee('<script>alert("guide-xss")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;guide-xss&quot;)&lt;/script&gt;', false);
    }

    /**
     * Confirms a content manager can publish a guide through the audited editor.
     */
    public function test_content_manager_can_create_a_guide(): void
    {
        $administrator = Administrator::factory()
            ->gameMaster([AdministratorPermission::ManageContent])
            ->create();
        $csrfToken = 'guide-content-manager-token';

        $response = $this
            ->withSession(['_token' => $csrfToken])
            ->actingAs($administrator, 'admin')
            ->post('/admin/content/news', [
                '_token' => $csrfToken,
                'slug' => 'starter-guide',
                'type' => 'guide',
                'title_en' => 'Starter guide',
                'title_bg' => null,
                'excerpt_en' => 'Everything needed to begin.',
                'excerpt_bg' => null,
                'body_en' => 'Create a character and enter Lorencia.',
                'body_bg' => null,
                'status' => 'published',
                'published_at' => null,
            ]);

        $response->assertRedirect()->assertSessionHasNoErrors();

        $post = NewsPost::query()->sole();

        $this->assertSame(NewsPostType::Guide, $post->type);
        $this->get('/guides/starter-guide')->assertOk()->assertSee('Starter guide');
    }

    /**
     * Confirms the guide library lists every reset level tier from the active profile.
     */
    public function test_guide_library_lists_reset_level_tiers(): void
    {
        $defaults = ResetProfileSettings::defaults();
        ResetProfile::query()->create([
            ...$defaults->toPersistenceArray(),
            'maximum_resets' => 120,
            'reset_level_tiers' => array_map(static fn (ResetLevelTier $tier): array => $tier->toArray(), [
                new ResetLevelTier(0, 350, 300),
                new ResetLevelTier(20, 380, 330),
                new ResetLevelTier(40, 400, 360),
            ]),
            'revision' => 1,
            'updated_by_administrator_id' => null,
        ]);

        $this->get('/guides')
            ->assertOk()
            ->assertSee(__('ui.guides.reset_levels_heading'))
            ->assertSeeInOrder(['0–19', '1–20', '350', '300', '20–39', '21–40', '380', '330', '40+', '41+', '400', '360']);
    }

    /**
     * Confirms the tier table is hidden while web resets are switched off.
     */
    public function test_guide_library_hides_reset_levels_when_resets_are_disabled(): void
    {
        ResetProfile::query()->create([
            ...ResetProfileSettings::defaults()->toPersistenceArray(),
            'enabled' => false,
            'revision' => 1,
            'updated_by_administrator_id' => null,
        ]);

        $this->get('/guides')
            ->assertOk()
            ->assertDontSee(__('ui.guides.reset_levels_heading'));
    }
}
