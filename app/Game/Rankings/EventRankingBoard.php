<?php

namespace App\Game\Rankings;

use App\Game\Contracts\EventRankingRepository;
use App\Game\Data\EventRankingEntry;
use App\Game\Data\EventRankingPage;
use App\Game\Data\EventRankingQuery;
use Illuminate\Support\Facades\Cache;

/**
 * Keeps the all-time event standings for one minute, so visitors do not repeat the same game database reads.
 */
final readonly class EventRankingBoard
{
    private const int CACHE_SECONDS = 60;

    /**
     * Creates the board with the active version's event ranking reader.
     */
    public function __construct(private EventRankingRepository $eventRankingRepository) {}

    /**
     * Returns one standings page, stored as plain arrays because the cache does not accept objects.
     */
    public function page(EventRankingQuery $query): EventRankingPage
    {
        $cacheKey = 'event-ranking:'.hash('sha256', (string) json_encode([
            $query->event->value,
            $query->level,
            $query->page,
            $query->perPage,
            mb_strtolower($query->search),
            $query->onlineOnly,
        ]));
        $storedPage = Cache::remember($cacheKey, self::CACHE_SECONDS, function () use ($query): array {
            $page = $this->eventRankingRepository->rankings($query);

            return [
                ...get_object_vars($page),
                'entries' => array_map(
                    static fn (EventRankingEntry $entry): array => get_object_vars($entry),
                    $page->entries,
                ),
            ];
        });
        $storedPage['entries'] = array_map(
            static fn (array $entry): EventRankingEntry => new EventRankingEntry(...$entry),
            $storedPage['entries'],
        );

        return new EventRankingPage(...$storedPage);
    }
}
