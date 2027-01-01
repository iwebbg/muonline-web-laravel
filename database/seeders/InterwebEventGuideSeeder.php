<?php

namespace Database\Seeders;

use App\Content\EventGuideLinks;
use App\Content\NewsPostStatus;
use App\Content\NewsPostType;
use App\Models\NewsPost;
use App\Servers\CurrentGameServer;
use Illuminate\Database\Seeder;

/**
 * Seeds the bilingual player guides of the Interweb servers, with the articles that belong to them.
 *
 * The guides describe the rules of one server, so each server profile has its own texts.
 * It can be run alone on a live website: an existing entry, including one that an
 * administrator edited, hid or deleted, is never changed.
 */
final class InterwebEventGuideSeeder extends Seeder
{
    /**
     * The text files of each server, without the language at the end of their names.
     *
     * `general` holds guides that are not about an event and `news` the first articles.
     *
     * @var array<string, array{events: string, general?: string, news?: string}>
     */
    private const SERVER_CONTENT = [
        'interweb_97d99i' => [
            'events' => 'interweb_event_guides',
        ],
        'interweb_season_6' => [
            'events' => 'interweb_season_6_event_guides',
            'general' => 'interweb_season_6_general_guides',
            'news' => 'interweb_season_6_news',
        ],
    ];

    /**
     * Creates the seeder with the source of the server name shown in the articles.
     */
    public function __construct(
        private readonly CurrentGameServer $currentGameServer,
    ) {}

    /**
     * Tells whether the server has its own articles and guides, so that it needs no example content.
     */
    public static function replacesExampleContent(string $serverProfile): bool
    {
        return isset(self::SERVER_CONTENT[$serverProfile]['news']);
    }

    /**
     * Creates the missing entries, unless the website serves a game server without guides.
     */
    public function run(): void
    {
        $serverProfile = (string) config('game.profile.key');
        $contentFiles = self::SERVER_CONTENT[$serverProfile] ?? null;

        if ($contentFiles === null) {
            return;
        }

        $posts = [
            ...$this->newsPosts($contentFiles['news'] ?? null),
            ...$this->generalGuidePosts($contentFiles['general'] ?? null),
            ...$this->eventGuidePosts($serverProfile, $contentFiles['events']),
        ];
        $publishedAt = now()->toImmutable();

        foreach ($posts as $position => $post) {
            // The website lists the latest entry first, so each following one is a minute older.
            $post['published_at'] = $publishedAt->modify('-'.$position.' minutes');

            NewsPost::withTrashed()->firstOrCreate(
                ['slug' => $post['slug']],
                $post,
            );
        }
    }

    /**
     * Builds the first articles of the server, with its current name in their text.
     *
     * @return list<array<string, mixed>>
     */
    private function newsPosts(?string $contentFile): array
    {
        if ($contentFile === null) {
            return [];
        }

        $english = $this->content($contentFile, 'en');
        $bulgarian = $this->content($contentFile, 'bg');
        $serverName = $this->currentGameServer->name();
        $posts = [];

        foreach ($english as $slug => $englishArticle) {
            $posts[] = $this->post(
                slug: $slug,
                type: NewsPostType::News,
                english: str_replace(':server', $serverName, $englishArticle),
                bulgarian: str_replace(':server', $serverName, $bulgarian[$slug]),
            );
        }

        return $posts;
    }

    /**
     * Builds the guides to the basics of the game, in the order of their file.
     *
     * @return list<array<string, mixed>>
     */
    private function generalGuidePosts(?string $contentFile): array
    {
        if ($contentFile === null) {
            return [];
        }

        $english = $this->content($contentFile, 'en');
        $bulgarian = $this->content($contentFile, 'bg');
        $posts = [];

        foreach ($english as $slug => $englishGuide) {
            $bulgarianGuide = $bulgarian[$slug];
            $englishGuide['body'] = $this->generalGuideBody($englishGuide['sections']);
            $bulgarianGuide['body'] = $this->generalGuideBody($bulgarianGuide['sections']);
            $posts[] = $this->post(
                slug: $slug,
                type: NewsPostType::Guide,
                english: $englishGuide,
                bulgarian: $bulgarianGuide,
            );
        }

        return $posts;
    }

    /**
     * Builds the guide that lists all events and one guide per event, in the reading order.
     *
     * @return list<array<string, mixed>>
     */
    private function eventGuidePosts(string $serverProfile, string $contentFile): array
    {
        $english = $this->content($contentFile, 'en');
        $bulgarian = $this->content($contentFile, 'bg');
        $posts = [
            $this->post(
                slug: EventGuideLinks::overviewSlug($serverProfile),
                type: NewsPostType::Guide,
                english: $english['overview'],
                bulgarian: $bulgarian['overview'],
            ),
        ];

        foreach ($english['guides'] as $guideKey => $englishGuide) {
            $bulgarianGuide = $bulgarian['guides'][$guideKey];
            $englishGuide['body'] = $this->body($englishGuide, $english['headings']);
            $bulgarianGuide['body'] = $this->body($bulgarianGuide, $bulgarian['headings']);
            $posts[] = $this->post(
                slug: EventGuideLinks::slug($serverProfile, $guideKey),
                type: NewsPostType::Guide,
                english: $englishGuide,
                bulgarian: $bulgarianGuide,
            );
        }

        return $posts;
    }

    /**
     * Reads the texts of one content file in the given language.
     *
     * @return array<string, mixed>
     */
    private function content(string $contentFile, string $locale): array
    {
        return require __DIR__.'/content/'.$contentFile.'_'.$locale.'.php';
    }

    /**
     * Returns the attributes of one published bilingual entry, still without its publication time.
     *
     * @param  array<string, mixed>  $english
     * @param  array<string, mixed>  $bulgarian
     * @return array<string, mixed>
     */
    private function post(
        string $slug,
        NewsPostType $type,
        array $english,
        array $bulgarian,
    ): array {
        return [
            'slug' => $slug,
            'type' => $type,
            'title_en' => $english['title'],
            'title_bg' => $bulgarian['title'],
            'excerpt_en' => $english['excerpt'],
            'excerpt_bg' => $bulgarian['excerpt'],
            'body_en' => $english['body'],
            'body_bg' => $bulgarian['body'],
            'status' => NewsPostStatus::Published,
        ];
    }

    /**
     * Joins the answers of one guide into plain text, because the website shows no HTML or Markdown.
     *
     * @param  array<string, mixed>  $guide
     * @param  array<string, string>  $headings
     */
    private function body(array $guide, array $headings): string
    {
        $sections = [];

        foreach ($headings as $sectionKey => $heading) {
            $sections[] = $heading."\n".$this->sectionText($guide[$sectionKey], isNumbered: $sectionKey === 'play');
        }

        return implode("\n\n", $sections);
    }

    /**
     * Joins the named sections of a general guide into plain text.
     *
     * @param  list<array{heading: string, content: string|list<string>}>  $sections
     */
    private function generalGuideBody(array $sections): string
    {
        $texts = [];

        foreach ($sections as $section) {
            $texts[] = $section['heading']."\n".$this->sectionText($section['content'], isNumbered: false);
        }

        return implode("\n\n", $texts);
    }

    /**
     * Writes a section as one paragraph, as bullets or as numbered steps.
     *
     * @param  string|list<string>  $content
     */
    private function sectionText(string|array $content, bool $isNumbered): string
    {
        if (is_string($content)) {
            return $content;
        }

        $lines = [];

        foreach ($content as $lineIndex => $line) {
            $marker = $isNumbered ? ($lineIndex + 1).'. ' : '• ';
            $lines[] = $marker.$line;
        }

        return implode("\n", $lines);
    }
}
