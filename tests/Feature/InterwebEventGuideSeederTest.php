<?php

namespace Tests\Feature;

use App\Content\NewsPostStatus;
use App\Content\NewsPostType;
use App\Models\NewsPost;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\InterwebEventGuideSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Verifies the player guides that the Interweb server receives for its events.
 */
final class InterwebEventGuideSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    /** The general guide and one guide for each of the 23 events. */
    private const GUIDE_COUNT = 24;

    /**
     * Selects the Interweb server, whose events the guides describe.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('game.profile.key', 'interweb_97d99i');
        config()->set('game.event_profile', 'interweb_97d99i');
    }

    /**
     * Confirms every guide is published, complete in both languages and fits its columns.
     */
    public function test_seeder_creates_every_guide_in_both_languages(): void
    {
        $this->seed(InterwebEventGuideSeeder::class);

        $posts = NewsPost::query()->get();
        $this->assertCount(self::GUIDE_COUNT, $posts);

        foreach ($posts as $post) {
            $this->assertSame(NewsPostType::Guide, $post->type);
            $this->assertSame(NewsPostStatus::Published, $post->status);

            foreach (['en', 'bg'] as $locale) {
                $body = $post->localizedBody($locale);

                $this->assertLessThanOrEqual(160, mb_strlen($post->localizedTitle($locale)), $post->slug);
                $this->assertLessThanOrEqual(300, mb_strlen($post->localizedExcerpt($locale)), $post->slug);
                $this->assertDoesNotMatchRegularExpression('/MU_|\.jsonc?|\.ts\b|DarksTeam|<[a-z]|\*\*/i', $body, $post->slug);
            }

            $this->assertMatchesRegularExpression('/\p{Cyrillic}/u', $post->body_bg, $post->slug);
            $this->assertDoesNotMatchRegularExpression('/\p{Cyrillic}/u', $post->body_en, $post->slug);
            $this->assertSame(
                substr_count($post->body_en, "\n"),
                substr_count($post->body_bg, "\n"),
                $post->slug,
            );
        }
    }

    /**
     * Confirms each event guide answers the eight player questions and numbers the steps.
     */
    public function test_event_guides_answer_every_player_question(): void
    {
        $this->seed(InterwebEventGuideSeeder::class);

        $eventGuides = NewsPost::query()->where('slug', 'like', 'event-%')->get();
        $this->assertCount(self::GUIDE_COUNT - 1, $eventGuides);

        foreach ($eventGuides as $guide) {
            foreach (['КАКВО Е', 'КОГА Е', 'КОЙ МОЖЕ ДА УЧАСТВА', 'КАК СЕ ВЛИЗА', 'КАК СЕ ИГРАЕ', 'КАК СЕ ПЕЧЕЛИ', 'КАКВО ТЕ ИЗВАЖДА', 'КОМАНДИ'] as $heading) {
                $this->assertStringContainsString($heading, $guide->body_bg, $guide->slug);
            }

            $this->assertStringContainsString("\n1. ", $guide->body_en, $guide->slug);
        }
    }

    /**
     * Confirms the guide library opens with the general guide, even right after the demo guides.
     */
    public function test_general_guide_is_listed_first(): void
    {
        $this->freezeTime();
        $this->seed(DatabaseSeeder::class);

        $posts = $this->get('/guides')->assertOk()->viewData('posts');

        $this->assertSame('events-and-commands', $posts->first()->slug);
        $this->get('/guides/events-and-commands')->assertOk()->assertSee('/survivor off');
        $this->withSession(['locale' => 'bg'])
            ->get('/guides/event-world-boss')
            ->assertOk()
            ->assertSee('World Boss (Световен бос)');
    }

    /**
     * Confirms a second run keeps edited, hidden and deleted guides exactly as the administrator left them.
     */
    public function test_seeder_never_overwrites_administrator_changes(): void
    {
        $this->seed(InterwebEventGuideSeeder::class);

        $editedGuide = NewsPost::query()->where('slug', 'event-quiz')->sole();
        $editedGuide->update([
            'title_bg' => 'Нашият куиз',
            'status' => NewsPostStatus::Draft,
        ]);
        NewsPost::query()->where('slug', 'event-bounty')->sole()->delete();

        $this->seed(InterwebEventGuideSeeder::class);

        $editedGuide->refresh();
        $this->assertSame('Нашият куиз', $editedGuide->title_bg);
        $this->assertSame(NewsPostStatus::Draft, $editedGuide->status);
        $this->assertSoftDeleted('news_posts', ['slug' => 'event-bounty']);
        $this->assertSame(self::GUIDE_COUNT, NewsPost::withTrashed()->count());
    }

    /**
     * Confirms other servers receive no guides, because their event rules are different.
     */
    public function test_seeder_does_nothing_for_another_server_profile(): void
    {
        config()->set('game.profile.key', 'darksteam_97d99i');

        $this->seed(InterwebEventGuideSeeder::class);

        $this->assertSame(0, NewsPost::query()->count());
    }

    /**
     * Confirms every event and activity of the server links to its own guide.
     */
    public function test_every_event_links_to_its_published_guide(): void
    {
        $this->get('/events')->assertOk()->assertDontSee('/guides/event-', false);

        $this->seed(InterwebEventGuideSeeder::class);

        $response = $this->get('/events')->assertOk();
        $eventKeys = [
            ...array_column($response->viewData('events'), 'key'),
            ...array_column($response->viewData('eventActivities'), 'key'),
        ];

        $this->assertEqualsCanonicalizing($eventKeys, array_keys($response->viewData('eventGuideLinks')));
        $response->assertSee(route('guides.show', 'event-devil-square'), false);

        NewsPost::query()->where('slug', 'event-quiz')->sole()->update(['status' => NewsPostStatus::Draft]);

        $this->get('/events')->assertOk()->assertDontSee(route('guides.show', 'event-quiz'), false);
    }
}
