<?php

namespace Database\Seeders;

use App\Content\EventGuideLinks;
use App\Content\NewsPostStatus;
use App\Content\NewsPostType;
use App\Models\NewsPost;
use DateTimeInterface;
use Illuminate\Database\Seeder;

/**
 * Seeds the bilingual player guides for every event of the Interweb 97d+99i server.
 *
 * It can be run alone on a live website: an existing guide, including one that an
 * administrator edited, hid or deleted, is never changed.
 */
final class InterwebEventGuideSeeder extends Seeder
{
    /**
     * Creates the missing guides, unless the website serves a different game server.
     */
    public function run(): void
    {
        if (config('game.profile.key') !== EventGuideLinks::SERVER_PROFILE) {
            return;
        }

        foreach ($this->posts(now()->toImmutable()) as $post) {
            NewsPost::withTrashed()->firstOrCreate(
                ['slug' => $post['slug']],
                $post,
            );
        }
    }

    /**
     * Builds the general guide and one guide per event, newest first in the reading order.
     *
     * The guide library lists the latest publication first, so each following guide is one minute older.
     *
     * @return list<array<string, mixed>>
     */
    private function posts(DateTimeInterface $publishedAt): array
    {
        $english = require __DIR__.'/content/interweb_event_guides_en.php';
        $bulgarian = require __DIR__.'/content/interweb_event_guides_bg.php';
        $posts = [
            $this->post(
                slug: EventGuideLinks::OVERVIEW_SLUG,
                english: $english['overview'],
                bulgarian: $bulgarian['overview'],
                publishedAt: $publishedAt,
            ),
        ];

        foreach ($english['guides'] as $guideKey => $englishGuide) {
            $bulgarianGuide = $bulgarian['guides'][$guideKey];
            $englishGuide['body'] = $this->body($englishGuide, $english['headings']);
            $bulgarianGuide['body'] = $this->body($bulgarianGuide, $bulgarian['headings']);
            $posts[] = $this->post(
                slug: EventGuideLinks::slug($guideKey),
                english: $englishGuide,
                bulgarian: $bulgarianGuide,
                publishedAt: $publishedAt->modify('-'.count($posts).' minutes'),
            );
        }

        return $posts;
    }

    /**
     * Returns the attributes of one published bilingual guide.
     *
     * @param  array<string, mixed>  $english
     * @param  array<string, mixed>  $bulgarian
     * @return array<string, mixed>
     */
    private function post(
        string $slug,
        array $english,
        array $bulgarian,
        DateTimeInterface $publishedAt,
    ): array {
        return [
            'slug' => $slug,
            'type' => NewsPostType::Guide,
            'title_en' => $english['title'],
            'title_bg' => $bulgarian['title'],
            'excerpt_en' => $english['excerpt'],
            'excerpt_bg' => $bulgarian['excerpt'],
            'body_en' => $english['body'],
            'body_bg' => $bulgarian['body'],
            'status' => NewsPostStatus::Published,
            'published_at' => $publishedAt,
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
            $sections[] = $heading."\n".$this->sectionText($sectionKey, $guide[$sectionKey]);
        }

        return implode("\n\n", $sections);
    }

    /**
     * Writes a section as one paragraph, as bullets or, for the way to play, as numbered steps.
     *
     * @param  string|list<string>  $content
     */
    private function sectionText(string $sectionKey, string|array $content): string
    {
        if (is_string($content)) {
            return $content;
        }

        $lines = [];

        foreach ($content as $lineIndex => $line) {
            $marker = $sectionKey === 'play' ? ($lineIndex + 1).'. ' : '• ';
            $lines[] = $marker.$line;
        }

        return implode("\n", $lines);
    }
}
