<?php

namespace App\Content;

use App\Models\NewsPost;

/**
 * Connects the events of the Interweb servers with their published player guides.
 */
final class EventGuideLinks
{
    /**
     * The game servers that have event guides, with the addresses of their guides.
     *
     * Each server has its own addresses, so a website that moves to another server never
     * links an event to the rules of the previous one. `guide_keys` names the guide of an
     * event that shares one with another entry or is called differently in the calendar.
     *
     * @var array<string, array{slug_prefix: string, overview_slug: string, guide_keys: array<string, string>}>
     */
    private const SERVER_GUIDES = [
        'interweb_97d99i' => [
            'slug_prefix' => 'event-',
            'overview_slug' => 'events-and-commands',
            'guide_keys' => [
                'golden-invasion' => 'golden-monsters',
                'red-dragon-invasion' => 'red-dragon',
                'happy-hour-evening' => 'happy-hour',
                'lucky-jewels' => 'lucky-jewels-mixes',
                'lucky-mixes' => 'lucky-jewels-mixes',
            ],
        ],
        'interweb_season_6' => [
            'slug_prefix' => 'season-6-event-',
            'overview_slug' => 'season-6-events-and-commands',
            'guide_keys' => [
                'happy-hour-evening' => 'happy-hour',
                'lucky-jewels' => 'lucky-jewels-mixes',
                'lucky-mixes' => 'lucky-jewels-mixes',
            ],
        ],
    ];

    /**
     * Returns the public address of the guide that lists every event of the server.
     */
    public static function overviewSlug(string $serverProfile): string
    {
        return self::SERVER_GUIDES[$serverProfile]['overview_slug'];
    }

    /**
     * Returns the stable public address of one event guide of the server.
     */
    public static function slug(string $serverProfile, string $guideKey): string
    {
        return self::SERVER_GUIDES[$serverProfile]['slug_prefix'].$guideKey;
    }

    /**
     * Returns the guide addresses by event key, leaving out events without a published guide.
     *
     * @param  list<string>  $eventKeys
     * @return array<string, string>
     */
    public function forEvents(array $eventKeys): array
    {
        $serverProfile = (string) config('game.event_profile');

        if (! array_key_exists($serverProfile, self::SERVER_GUIDES)) {
            return [];
        }

        $guideKeys = self::SERVER_GUIDES[$serverProfile]['guide_keys'];
        $slugs = [];

        foreach ($eventKeys as $eventKey) {
            $slugs[$eventKey] = self::slug($serverProfile, $guideKeys[$eventKey] ?? $eventKey);
        }

        $publishedSlugs = NewsPost::query()
            ->where('type', NewsPostType::Guide)
            ->where('status', NewsPostStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereIn('slug', array_values($slugs))
            ->pluck('slug')
            ->all();
        $links = [];

        foreach ($slugs as $eventKey => $slug) {
            if (in_array($slug, $publishedSlugs, true)) {
                $links[$eventKey] = route('guides.show', $slug);
            }
        }

        return $links;
    }
}
