<?php

namespace App\Game\Rankings;

use App\Game\Contracts\WeeklyContestRepository;
use App\Game\Data\ContestPlace;
use App\Game\Data\ContestStanding;
use App\Game\Data\ContestWin;
use App\Game\Data\ServerFirstRecord;
use App\Game\Versions\Contracts\GameVersionProfile;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Lang;

/**
 * Prepares the weekly contest and the hall of fame for the public pages.
 *
 * Reads are kept for one minute as plain arrays, because the cache does not accept objects. Names, links and
 * dates are added afterwards, so the cached rows suit every language and address.
 *
 * @phpstan-type PublicPlace array{rank: int, name: string, profileUrl: string|null, points: int, wins: int, plays: int}
 * @phpstan-type PublicWin array{id: int, event: string, rank: int, name: string, profileUrl: string|null, points: int, wins: int, credits: int, startedAt: CarbonImmutable, endedAt: CarbonImmutable}
 */
final readonly class WeeklyContestBoard
{
    private const int CACHE_SECONDS = 60;

    private const int PLACES_PER_EVENT = 10;

    private const int RECENT_WINNERS = 12;

    /**
     * Creates the board with the active game version and its contest reader.
     */
    public function __construct(
        private GameVersionProfile $versionProfile,
        private WeeklyContestRepository $contestRepository,
    ) {}

    /**
     * Tells whether the active game server runs a weekly contest.
     */
    public function isAvailable(): bool
    {
        return $this->versionProfile->capabilities()->weeklyContest;
    }

    /**
     * Returns the current table of every contest event in the usual event order.
     *
     * @return list<array{event: string, rules: string|null, startedAt: CarbonImmutable, places: list<PublicPlace>}>
     */
    public function currentTables(): array
    {
        $rows = $this->remember('current', fn (): array => array_map(
            fn (ContestStanding $standing): array => [
                'eventCode' => $standing->eventCode,
                'startedAt' => $standing->startedAt,
                'places' => $this->plainRows($standing->places),
            ],
            $this->contestRepository->standings(self::PLACES_PER_EVENT),
        ));
        $eventOrder = array_flip(array_column(EventRankingEvent::cases(), 'value'));
        usort($rows, static fn (array $first, array $second): int => [
            $eventOrder[$first['eventCode']] ?? PHP_INT_MAX,
            $first['eventCode'],
        ] <=> [
            $eventOrder[$second['eventCode']] ?? PHP_INT_MAX,
            $second['eventCode'],
        ]);
        $tables = [];

        foreach ($rows as $row) {
            $tables[] = [
                'event' => $this->eventName($row['eventCode']),
                'rules' => $this->eventRules($row['eventCode']),
                'startedAt' => $this->localTime($row['startedAt']),
                'places' => array_map($this->publicPlace(...), $row['places']),
            ];
        }

        return $tables;
    }

    /**
     * Returns the current contest events with their leaders for the home page.
     *
     * A contest read must not take the whole home page down, for example while the game database still
     * lacks the contest tables. Such a failure is reported and the box is left out.
     *
     * @return list<array{event: string, leader: PublicPlace|null}>
     */
    public function homeSummary(): array
    {
        if (! $this->isAvailable()) {
            return [];
        }

        try {
            $tables = $this->currentTables();
        } catch (QueryException $exception) {
            report($exception);

            return [];
        }

        return array_map(
            static fn (array $table): array => [
                'event' => $table['event'],
                'leader' => $table['places'][0] ?? null,
            ],
            $tables,
        );
    }

    /**
     * Counts the closed weeks for pagination.
     */
    public function closedWeekCount(): int
    {
        return Cache::remember(
            'weekly-contest:week-count',
            self::CACHE_SECONDS,
            fn (): int => $this->contestRepository->closedWeekCount(),
        );
    }

    /**
     * Returns one page of closed weeks, each represented by its first place.
     *
     * @return list<PublicWin>
     */
    public function closedWeeks(int $page, int $perPage): array
    {
        $rows = $this->remember(
            sprintf('weeks:%d:%d', $page, $perPage),
            fn (): array => $this->plainRows(
                $this->contestRepository->closedWeeks(($page - 1) * $perPage, $perPage),
            ),
        );

        return array_map($this->publicWin(...), $rows);
    }

    /**
     * Returns one closed week with its paid places and full table, or null when it does not exist.
     *
     * @return array{week: PublicWin, paidPlaces: list<PublicWin>, places: list<PublicPlace>}|null
     */
    public function closedWeek(int $weekId): ?array
    {
        $rows = $this->remember('week:'.$weekId, function () use ($weekId): array {
            $week = $this->contestRepository->closedWeek($weekId);

            if ($week === null) {
                return [];
            }

            return [
                'week' => get_object_vars($week),
                'paidPlaces' => $this->plainRows($this->contestRepository->paidPlaces($week)),
                'places' => $this->plainRows($this->contestRepository->finalTable($week)),
            ];
        });

        if ($rows === []) {
            return null;
        }

        return [
            'week' => $this->publicWin($rows['week']),
            'paidPlaces' => array_map($this->publicWin(...), $rows['paidPlaces']),
            'places' => array_map($this->publicPlace(...), $rows['places']),
        ];
    }

    /**
     * Returns the winners of the most recently closed weeks.
     *
     * @return list<PublicWin>
     */
    public function recentWinners(): array
    {
        return $this->closedWeeks(1, self::RECENT_WINNERS);
    }

    /**
     * Returns every server first in the order it was achieved.
     *
     * @return list<array{title: string, name: string, profileUrl: string|null, credits: int, achievedAt: CarbonImmutable}>
     */
    public function serverFirsts(): array
    {
        $rows = $this->remember(
            'server-firsts',
            fn (): array => $this->plainRows($this->contestRepository->serverFirsts()),
        );

        return array_map(fn (array $row): array => [
            'title' => $row['title'],
            'name' => $row['name'],
            'profileUrl' => $this->profileUrl($row),
            'credits' => $row['credits'],
            'achievedAt' => $this->localTime($row['achievedAt']),
        ], $rows);
    }

    /**
     * Keeps one read for a minute.
     *
     * @param  Closure(): array<array-key, mixed>  $read
     * @return array<array-key, mixed>
     */
    private function remember(string $name, Closure $read): array
    {
        return Cache::remember('weekly-contest:'.$name, self::CACHE_SECONDS, $read);
    }

    /**
     * Turns typed rows into arrays the cache accepts.
     *
     * @param  list<ContestPlace|ContestWin|ServerFirstRecord>  $records
     * @return list<array<string, mixed>>
     */
    private function plainRows(array $records): array
    {
        return array_map(
            static fn (ContestPlace|ContestWin|ServerFirstRecord $record): array => get_object_vars($record),
            $records,
        );
    }

    /**
     * Adds the profile link to a cached place.
     *
     * @param  array<string, mixed>  $row
     * @return PublicPlace
     */
    private function publicPlace(array $row): array
    {
        return [
            'rank' => $row['rank'],
            'name' => $row['name'],
            'profileUrl' => $this->profileUrl($row),
            'points' => $row['points'],
            'wins' => $row['wins'],
            'plays' => $row['plays'],
        ];
    }

    /**
     * Adds the event name, profile link and local dates to a cached paid place.
     *
     * @param  array<string, mixed>  $row
     * @return PublicWin
     */
    private function publicWin(array $row): array
    {
        return [
            'id' => $row['id'],
            'event' => $this->eventName($row['eventCode']),
            'rank' => $row['rank'],
            'name' => $row['name'],
            'profileUrl' => $this->profileUrl($row),
            'points' => $row['points'],
            'wins' => $row['wins'],
            'credits' => $row['credits'],
            'startedAt' => $this->localTime($row['startedAt']),
            'endedAt' => $this->localTime($row['endedAt']),
        ];
    }

    /**
     * Links a character that still exists; the page of a deleted one would only answer "not found".
     *
     * @param  array<string, mixed>  $row
     */
    private function profileUrl(array $row): ?string
    {
        return $row['characterExists'] ? route('characters.show', $row['name']) : null;
    }

    /**
     * Returns the event's public name, or its code when the server adds an event the site does not know yet.
     */
    private function eventName(string $eventCode): string
    {
        $event = EventRankingEvent::tryFrom($eventCode);

        return $event === null ? $eventCode : Lang::get('ui.rankings.events_names.'.$event->key());
    }

    /**
     * Returns how points and wins are earned in a known event.
     */
    private function eventRules(string $eventCode): ?string
    {
        $event = EventRankingEvent::tryFrom($eventCode);

        return $event === null ? null : Lang::get('ui.rankings.events_rules.'.$event->key());
    }

    /**
     * Converts a database timestamp to the server's public time zone.
     */
    private function localTime(string $timestamp): CarbonImmutable
    {
        return CarbonImmutable::parse($timestamp)->setTimezone((string) config('game.event_timezone'));
    }
}
