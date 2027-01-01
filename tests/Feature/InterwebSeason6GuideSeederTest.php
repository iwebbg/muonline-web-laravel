<?php

namespace Tests\Feature;

use App\Content\EventGuideLinks;
use App\Content\NewsPostStatus;
use App\Content\NewsPostType;
use App\Game\Events\EventDefinition;
use App\Game\Events\EventProfileReader;
use App\Models\Download;
use App\Models\GameServer;
use App\Models\NewsPost;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\InterwebEventGuideSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Verifies the articles and player guides that a website of the Interweb Season 6 server receives.
 */
final class InterwebSeason6GuideSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const NEWS_COUNT = 2;

    private const GENERAL_GUIDE_COUNT = 18;

    /** The guide that lists all events and one guide for each of the 34 events and activities. */
    private const EVENT_GUIDE_COUNT = 35;

    /**
     * Selects the Season 6 server, whose rules the guides describe.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('game.profile.key', 'interweb_season_6');
        config()->set('game.event_profile', 'interweb_season_6');
    }

    /**
     * Confirms every entry is published, complete in both languages and fits its columns.
     */
    public function test_seeder_creates_every_entry_in_both_languages(): void
    {
        $this->seed(InterwebEventGuideSeeder::class);

        $posts = NewsPost::query()->get();
        $guideCount = self::GENERAL_GUIDE_COUNT + self::EVENT_GUIDE_COUNT;
        $this->assertSame(self::NEWS_COUNT, $posts->where('type', NewsPostType::News)->count());
        $this->assertSame($guideCount, $posts->where('type', NewsPostType::Guide)->count());

        foreach ($posts as $post) {
            $this->assertSame(NewsPostStatus::Published, $post->status);

            foreach (['en', 'bg'] as $locale) {
                $text = $post->localizedTitle($locale)."\n".$post->localizedExcerpt($locale)."\n".$post->localizedBody($locale);

                $this->assertLessThanOrEqual(160, mb_strlen($post->localizedTitle($locale)), $post->slug);
                $this->assertLessThanOrEqual(300, mb_strlen($post->localizedExcerpt($locale)), $post->slug);
                $this->assertDoesNotMatchRegularExpression('/MU_|\.jsonc?|\.ts\b|:server|https?:|<[a-z]|\*\*/i', $text, $post->slug);
            }

            $this->assertMatchesRegularExpression('/\p{Cyrillic}/u', $post->body_bg, $post->slug);
            $this->assertDoesNotMatchRegularExpression('/\p{Cyrillic}/u', $post->body_en, $post->slug);
        }
    }

    /**
     * Confirms the content files of both languages have the same keys and no empty text.
     */
    #[DataProvider('contentFiles')]
    public function test_languages_have_the_same_structure_without_empty_sections(string $contentFile): void
    {
        $english = $this->flattened($this->content($contentFile, 'en'));
        $bulgarian = $this->flattened($this->content($contentFile, 'bg'));

        $this->assertSame(array_keys($english), array_keys($bulgarian));

        foreach ([...array_values($english), ...array_values($bulgarian)] as $text) {
            $this->assertIsString($text);
            $this->assertNotSame('', trim($text));
        }
    }

    /**
     * Confirms both languages name the same numbers in every text, so a correction cannot reach only one.
     */
    #[DataProvider('contentFiles')]
    public function test_languages_name_the_same_numbers(string $contentFile): void
    {
        $english = $this->flattened($this->content($contentFile, 'en'));
        $bulgarian = $this->flattened($this->content($contentFile, 'bg'));

        foreach ($english as $path => $englishText) {
            $this->assertSame(
                $this->numbers($englishText),
                $this->numbers($bulgarian[$path]),
                $contentFile.': '.$path,
            );
        }
    }

    /**
     * Lists the content files of the Season 6 server.
     *
     * @return array<string, array{string}>
     */
    public static function contentFiles(): array
    {
        return [
            'event guides' => ['interweb_season_6_event_guides'],
            'general guides' => ['interweb_season_6_general_guides'],
            'news' => ['interweb_season_6_news'],
        ];
    }

    /**
     * Confirms each calendar entry links to a guide that opens and describes that event.
     */
    public function test_every_calendar_entry_links_to_its_guide(): void
    {
        $this->seed(InterwebEventGuideSeeder::class);

        $response = $this->get('/events')->assertOk();
        $entries = [
            ...$response->viewData('events'),
            ...array_map(
                static fn (object $activity): array => (array) $activity,
                $response->viewData('eventActivities'),
            ),
        ];
        $guideLinks = $response->viewData('eventGuideLinks');

        $this->assertEqualsCanonicalizing(array_column($entries, 'key'), array_keys($guideLinks));

        foreach ($entries as $entry) {
            $firstWordOfName = explode(' ', $entry['name'])[0];

            $response->assertSee($guideLinks[$entry['key']], false);
            $this->get($guideLinks[$entry['key']])->assertOk()->assertSee($firstWordOfName);
        }
    }

    /**
     * Confirms the Castle Siege entry, which the calendar takes from the game database, has its guide too.
     */
    public function test_castle_siege_entry_links_to_its_guide(): void
    {
        $this->seed(InterwebEventGuideSeeder::class);

        $siege = config('game_events.profiles.interweb_season_6.castle_siege');
        $links = $this->app->make(EventGuideLinks::class)->forEvents([$siege['key']]);

        $this->get($links[$siege['key']])
            ->assertOk()
            ->assertSee('Castle Siege')
            ->assertSee('Saturday '.$siege['battle_time']);
    }

    /**
     * Confirms every start time of the calendar stands in the guide of its event, in both languages.
     */
    public function test_guide_times_agree_with_the_calendar(): void
    {
        $guides = $this->content('interweb_season_6_event_guides', 'en')['guides'];
        $guideKeys = [
            'happy-hour-evening' => 'happy-hour',
            'lucky-jewels' => 'lucky-jewels-mixes',
            'lucky-mixes' => 'lucky-jewels-mixes',
        ];
        $checkedTimes = 0;

        foreach ($this->app->make(EventProfileReader::class)->definitions() as $definition) {
            $when = $guides[$guideKeys[$definition->key] ?? $definition->key]['when'];
            $whenText = is_array($when) ? implode("\n", $when) : $when;

            foreach ($this->startTimes($definition) as $time) {
                $this->assertStringContainsString($time, $whenText, $definition->key);
                $checkedTimes++;
            }
        }

        $this->assertGreaterThan(50, $checkedTimes);
    }

    /**
     * Confirms the entered events name the levels of the server's own table.
     *
     * @param  list<string>  $levels
     */
    #[DataProvider('eventLevels')]
    public function test_entered_events_name_the_levels_of_the_server(string $guideKey, array $levels): void
    {
        foreach (['en', 'bg'] as $locale) {
            $who = $this->content('interweb_season_6_event_guides', $locale)['guides'][$guideKey]['who'];
            $whoText = implode("\n", (array) $who);

            preg_match_all('/\d+–\d+/u', $whoText, $matches);

            $this->assertSame($levels, $matches[0], $guideKey.' '.$locale);
        }
    }

    /**
     * Lists the usual levels and then those of the classes that enter earlier, from the server's levels table.
     *
     * @return array<string, array{string, list<string>}>
     */
    public static function eventLevels(): array
    {
        return [
            'Devil Square' => ['devil-square', ['15–130', '131–180', '181–230', '231–280', '281–330', '331–400', '10–110', '111–160', '161–210', '211–260', '261–310', '311–400']],
            'Blood Castle' => ['blood-castle', ['15–80', '81–130', '131–180', '181–230', '231–280', '281–330', '331–400', '10–60', '61–110', '111–160', '161–210', '211–260', '261–310', '311–400']],
            'Chaos Castle' => ['chaos-castle', ['15–49', '50–119', '120–179', '180–239', '240–299', '300–400', '15–29', '30–99', '100–159', '160–219', '220–279', '280–400']],
            'Illusion Temple' => ['illusion-temple', ['220–270', '271–320', '321–350', '351–380', '381–400']],
            'Doppelganger' => ['doppelganger', ['1–400']],
            'Imperial Guardian' => ['imperial-guardian', ['150–400']],
            'Kanturu' => ['kanturu', ['350–400']],
        ];
    }

    /**
     * Confirms a second run keeps edited, hidden and deleted entries exactly as the administrator left them.
     */
    public function test_seeder_never_overwrites_administrator_changes(): void
    {
        $this->seed(InterwebEventGuideSeeder::class);

        $editedGuide = NewsPost::query()->where('slug', 'season-6-event-quiz')->sole();
        $editedGuide->update([
            'title_bg' => 'Нашият куиз',
            'status' => NewsPostStatus::Draft,
        ]);
        NewsPost::query()->where('slug', 'season-6-vip')->sole()->delete();
        NewsPost::query()->where('slug', 'season-6-welcome')->sole()->delete();
        $before = NewsPost::withTrashed()->orderBy('id')->get()->toArray();

        $this->travel(1)->hours();
        $this->seed(InterwebEventGuideSeeder::class);

        $this->assertSame($before, NewsPost::withTrashed()->orderBy('id')->get()->toArray());
    }

    /**
     * Confirms a fresh website gets the Season 6 content instead of the invented example content.
     */
    public function test_fresh_website_has_no_example_content(): void
    {
        $this->freezeTime();
        GameServer::factory()->current()->create(['name' => 'Test Realm']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, Download::query()->count());
        $exampleCount = NewsPost::query()
            ->whereIn('type', [NewsPostType::News, NewsPostType::Guide])
            ->where('slug', 'not like', 'season-6-%')
            ->count();
        $this->assertSame(0, $exampleCount);
        $this->get('/news')->assertOk()->assertSee('Welcome to Test Realm');
        $this->get('/news/season-6-welcome')->assertOk()->assertSee('Welcome to Test Realm. This is');
        $posts = $this->get('/guides')->assertOk()->viewData('posts');
        $this->assertSame('season-6-getting-started', $posts->first()->slug);
        $this->withSession(['locale' => 'bg'])
            ->get('/guides/season-6-classes')
            ->assertOk()
            ->assertSee('Седемте класа');
    }

    /**
     * Confirms the 97d+99i server and the Season 6 server never receive or link each other's guides.
     */
    public function test_other_interweb_server_keeps_only_its_own_guides(): void
    {
        $this->seed(InterwebEventGuideSeeder::class);

        config()->set('game.profile.key', 'interweb_97d99i');
        config()->set('game.event_profile', 'interweb_97d99i');

        $this->get('/events')->assertOk()->assertDontSee('/guides/', false);

        NewsPost::query()->forceDelete();
        $this->seed(InterwebEventGuideSeeder::class);

        $this->assertSame(0, NewsPost::query()->where('slug', 'like', 'season-6-%')->count());
        $this->assertSame(24, NewsPost::query()->count());
    }

    /**
     * Confirms the Golden Archer is announced in both of his towns.
     */
    public function test_golden_archer_stands_in_both_towns(): void
    {
        $this->get('/events')->assertOk()->assertSee('Lorencia and Devias');
        $this->withSession(['locale' => 'bg'])->get('/events')->assertOk()->assertSee('Lorencia и Devias');
    }

    /**
     * Returns the start times of one day; an event of every hour shows only its first three.
     *
     * @return list<string>
     */
    private function startTimes(EventDefinition $definition): array
    {
        if ($definition->intervalMinutes === null) {
            return $definition->times;
        }

        $firstStart = CarbonImmutable::parse('2027-01-01 '.$definition->intervalAnchor);
        $startsPerDay = intdiv(1_440, $definition->intervalMinutes);
        $times = [];

        foreach (range(0, min($startsPerDay, $definition->intervalMinutes === 60 ? 3 : 24) - 1) as $startNumber) {
            $times[] = $firstStart->addMinutes($startNumber * $definition->intervalMinutes)->format('H:i');
        }

        return $times;
    }

    /**
     * Returns the texts of one content file.
     *
     * @return array<string, mixed>
     */
    private function content(string $contentFile, string $locale): array
    {
        return require database_path('seeders/content/'.$contentFile.'_'.$locale.'.php');
    }

    /**
     * Returns every text of a content file by its path, so that lists of different length differ in keys.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    private function flattened(array $content): array
    {
        return collect($content)->dot()->all();
    }

    /**
     * Returns the numbers of a text in ascending order, without the thousands separator of its language.
     *
     * @return list<string>
     */
    private function numbers(string $text): array
    {
        $plainText = preg_replace('/(?<=\d)[ ,](?=\d{3}(?!\d))/', '', $text);
        preg_match_all('/\d+/', (string) $plainText, $matches);
        $numbers = $matches[0];
        sort($numbers, SORT_NUMERIC);

        return $numbers;
    }
}
