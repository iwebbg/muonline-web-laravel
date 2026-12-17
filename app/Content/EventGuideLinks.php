<?php

namespace App\Content;

use App\Models\NewsPost;

/**
 * Connects the events of the Interweb server with their published player guides.
 */
final class EventGuideLinks
{
    /** The only game server profile whose rules the seeded guides describe. */
    public const SERVER_PROFILE = 'interweb_97d99i';

    /** The guide that lists every event and command. */
    public const OVERVIEW_SLUG = 'events-and-commands';

    /** Event keys whose guide has a different name, because one guide covers more than one entry. */
    private const GUIDE_KEYS = [
        'golden-invasion' => 'golden-monsters',
        'red-dragon-invasion' => 'red-dragon',
        'happy-hour-evening' => 'happy-hour',
        'lucky-jewels' => 'lucky-jewels-mixes',
        'lucky-mixes' => 'lucky-jewels-mixes',
    ];

    /**
     * Returns the stable public address of the guide with the given key.
     */
    public static function slug(string $guideKey): string
    {
        return 'event-'.$guideKey;
    }

    /**
     * Returns the guide addresses by event key, leaving out events without a published guide.
     *
     * @param  list<string>  $eventKeys
     * @return array<string, string>
     */
    public function forEvents(array $eventKeys): array
    {
        if (config('game.event_profile') !== self::SERVER_PROFILE) {
            return [];
        }

        $slugs = [];

        foreach ($eventKeys as $eventKey) {
            $slugs[$eventKey] = self::slug(self::GUIDE_KEYS[$eventKey] ?? $eventKey);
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
