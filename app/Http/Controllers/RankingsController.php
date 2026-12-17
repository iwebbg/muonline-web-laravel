<?php

namespace App\Http\Controllers;

use App\Game\Contracts\CastleSiegeReadRepository;
use App\Game\Contracts\EventRankingRepository;
use App\Game\Contracts\GensMembershipRepository;
use App\Game\Contracts\RealmReadRepository;
use App\Game\Data\CharacterRankingPage;
use App\Game\Data\EventRankingPage;
use App\Game\Data\GensRankingPage;
use App\Game\Data\GuildRankingPage;
use App\Game\Rankings\EventRankingEvent;
use App\Game\Rankings\RankingBoard;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\HallOfFame\HallOfFameBoard;
use App\Http\Requests\RankingDataRequest;
use App\Models\HallOfFamePeriod;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

/**
 * Displays and serves the interactive public ranking explorer.
 */
final class RankingsController extends Controller
{
    /**
     * Creates the controller with the active version class catalog.
     */
    public function __construct(
        private readonly GameVersionProfile $versionProfile,
        private readonly HallOfFameBoard $hallOfFameBoard,
    ) {}

    /**
     * Displays the explorer with its first server-rendered data page.
     */
    public function __invoke(
        RankingDataRequest $request,
        RealmReadRepository $realmReadRepository,
        CastleSiegeReadRepository $castleSiegeReadRepository,
        GensMembershipRepository $gensMembershipRepository,
        EventRankingRepository $eventRankingRepository,
    ): View {
        return view('rankings', [
            'rankingPage' => $this->payload(
                $request,
                $realmReadRepository,
                $castleSiegeReadRepository,
                $gensMembershipRepository,
                $eventRankingRepository,
            ),
            'eventRankingEvents' => $this->eventOptions(),
            'rankingDataUrl' => route('rankings.data'),
            'rankingBoards' => $this->rankingBoards(),
            'classFilters' => $this->classFilters(),
        ]);
    }

    /**
     * Returns one validated ranking page for asynchronous navigation.
     */
    public function data(
        RankingDataRequest $request,
        RealmReadRepository $realmReadRepository,
        CastleSiegeReadRepository $castleSiegeReadRepository,
        GensMembershipRepository $gensMembershipRepository,
        EventRankingRepository $eventRankingRepository,
    ): JsonResponse {
        return response()->json($this->payload(
            $request,
            $realmReadRepository,
            $castleSiegeReadRepository,
            $gensMembershipRepository,
            $eventRankingRepository,
        ));
    }

    /**
     * Builds the common response for the initial view and asynchronous calls.
     *
     * @return array<string, mixed>
     */
    private function payload(
        RankingDataRequest $request,
        RealmReadRepository $realmReadRepository,
        CastleSiegeReadRepository $castleSiegeReadRepository,
        GensMembershipRepository $gensMembershipRepository,
        EventRankingRepository $eventRankingRepository,
    ): array {
        $board = $request->board();

        if ($board === RankingBoard::Events) {
            return $this->eventsPayload(
                $eventRankingRepository->rankings($request->eventQuery()),
                $request,
            );
        }

        if ($board === RankingBoard::HallOfFame) {
            return $this->hallOfFamePayload($request);
        }

        if ($board === RankingBoard::CastleSiege) {
            return $this->castleSiegePayload(
                $request,
                $realmReadRepository,
                $castleSiegeReadRepository,
            );
        }

        if ($board === RankingBoard::Guilds) {
            return $this->guildPayload(
                $board,
                $realmReadRepository->guildRankings($request->guildQuery()),
                $request,
            );
        }

        if ($board === RankingBoard::Gens) {
            return $this->gensPayload(
                $gensMembershipRepository->rankings($request->gensQuery()),
                $request,
            );
        }

        return $this->characterPayload(
            $board,
            $realmReadRepository->characterRankings($request->characterQuery()),
            $request,
        );
    }

    /**
     * Serializes one Hall of Fame period's heroes in placement order with the selectable periods.
     *
     * @return array<string, mixed>
     */
    private function hallOfFamePayload(RankingDataRequest $request): array
    {
        $periods = $this->hallOfFameBoard->periods();
        $requestedPeriodId = $request->hallOfFamePeriodId();
        $selectedPeriod = $requestedPeriodId === null
            ? $this->hallOfFameBoard->latestPeriod()
            : $periods->firstWhere('id', $requestedPeriodId);
        $selectedPeriod ??= $this->hallOfFameBoard->latestPeriod();
        $search = trim((string) $request->input('search', ''));
        $perPage = max(2, min($request->integer('per_page', 12), 25));
        $currentPage = max(1, $request->integer('page', 1));
        $total = $selectedPeriod instanceof HallOfFamePeriod
            ? $this->hallOfFameBoard->matchingEntries($selectedPeriod, $search)->count()
            : 0;
        $items = $selectedPeriod instanceof HallOfFamePeriod
            ? $this->hallOfFameBoard->heroes($selectedPeriod, $search, ($currentPage - 1) * $perPage, $perPage)
            : [];
        $periodOptions = [];

        foreach ($periods as $period) {
            $periodOptions[] = [
                'id' => $period->getKey(),
                'label' => $this->hallOfFameBoard->periodLabel($period),
            ];
        }

        return [
            'board' => RankingBoard::HallOfFame->value,
            'class_filter' => '',
            'search' => $search,
            'online_only' => false,
            'items' => $items,
            'period' => $selectedPeriod?->getKey(),
            'periods' => $periodOptions,
            'meta' => [
                'current_page' => $currentPage,
                'last_page' => max(1, (int) ceil($total / $perPage)),
                'per_page' => $perPage,
                'total' => $total,
                'from' => $total === 0 ? 0 : ($currentPage - 1) * $perPage + 1,
                'to' => min(($currentPage - 1) * $perPage + count($items), $total),
            ],
        ];
    }

    /**
     * Serializes the authoritative current Castle Siege owner as one guild result.
     *
     * @return array<string, mixed>
     */
    private function castleSiegePayload(
        RankingDataRequest $request,
        RealmReadRepository $realmReadRepository,
        CastleSiegeReadRepository $castleSiegeReadRepository,
    ): array {
        $configuration = config('game_events.profiles.'.config('game.event_profile').'.castle_siege', []);
        $mapServerGroup = is_array($configuration)
            ? (int) ($configuration['map_server_group'] ?? 0)
            : 0;
        $timezone = new DateTimeZone((string) config('game.event_timezone', 'Europe/Sofia'));
        $state = $castleSiegeReadRepository->state($mapServerGroup, $timezone);
        $search = trim((string) $request->input('search', ''));
        $ownerGuild = $state?->castleOccupied === true ? $state->ownerGuild : null;
        $guild = $ownerGuild === null
            ? null
            : $realmReadRepository->publicGuild($ownerGuild);
        $matchesSearch = $ownerGuild !== null && ($search === ''
            || str_contains(mb_strtolower($ownerGuild), mb_strtolower($search))
            || ($guild !== null && str_contains(mb_strtolower($guild->master), mb_strtolower($search))));
        $items = [];

        if ($ownerGuild !== null && $matchesSearch) {
            $items[] = [
                'rank' => 1,
                'name' => $ownerGuild,
                'master' => $guild?->master ?? '',
                'score' => $guild?->score ?? 0,
                'members' => $guild === null ? 0 : count($guild->members),
                'mark_colors' => $guild?->markColors ?? [],
                'profile_url' => route('guilds.show', $ownerGuild),
            ];
        }

        $total = count($items);

        return [
            'board' => RankingBoard::CastleSiege->value,
            'class_filter' => '',
            'search' => $search,
            'online_only' => false,
            'items' => $items,
            'meta' => [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => 1,
                'total' => $total,
                'from' => $total,
                'to' => $total,
            ],
        ];
    }

    /**
     * Serializes one character ranking page with absolute positions.
     *
     * @return array<string, mixed>
     */
    private function characterPayload(
        RankingBoard $board,
        CharacterRankingPage $page,
        RankingDataRequest $request,
    ): array {
        $items = [];
        $offset = ($page->page - 1) * $page->perPage;

        foreach ($page->entries as $index => $entry) {
            if ($board === RankingBoard::Staff) {
                $items[] = [
                    'rank' => $offset + $index + 1,
                    'name' => $entry->name,
                    'class' => $entry->className,
                    'class_abbreviation' => $entry->classAbbreviation,
                    'image' => $entry->image,
                    'level' => $entry->level,
                    'displayLevel' => $entry->displayLevel(),
                    'online' => $entry->online,
                ];

                continue;
            }

            $items[] = [
                'rank' => $offset + $index + 1,
                ...$entry->toArray(),
                'profile_url' => route('characters.show', $entry->name),
            ];
        }

        return $this->basePayload($board, $page, $items, $request);
    }

    /**
     * Serializes one guild ranking page with absolute positions.
     *
     * @return array<string, mixed>
     */
    private function guildPayload(
        RankingBoard $board,
        GuildRankingPage $page,
        RankingDataRequest $request,
    ): array {
        $items = [];
        $offset = ($page->page - 1) * $page->perPage;

        foreach ($page->entries as $index => $entry) {
            $items[] = [
                'rank' => $offset + $index + 1,
                ...$entry->toArray(),
                'profile_url' => route('guilds.show', $entry->name),
            ];
        }

        return $this->basePayload($board, $page, $items, $request);
    }

    /**
     * Serializes one public Gens ranking page with family labels.
     *
     * @return array<string, mixed>
     */
    private function gensPayload(GensRankingPage $page, RankingDataRequest $request): array
    {
        $items = [];
        $offset = ($page->page - 1) * $page->perPage;

        foreach ($page->entries as $index => $entry) {
            $items[] = [
                'rank' => $offset + $index + 1,
                ...$entry->toArray(),
                'family_name' => __('ui.account.gens_families.'.$entry->family->value),
                'profile_url' => route('characters.show', $entry->name),
            ];
        }

        return $this->basePayload(RankingBoard::Gens, $page, $items, $request);
    }

    /**
     * Serializes one event standings page and echoes the selected event and level.
     *
     * @return array<string, mixed>
     */
    private function eventsPayload(EventRankingPage $page, RankingDataRequest $request): array
    {
        $query = $request->eventQuery();
        $items = [];
        $offset = ($page->page - 1) * $page->perPage;

        foreach ($page->entries as $index => $entry) {
            $items[] = [
                'rank' => $offset + $index + 1,
                ...$entry->toArray(),
                'profile_url' => route('characters.show', $entry->name),
            ];
        }

        return [
            ...$this->basePayload(RankingBoard::Events, $page, $items, $request),
            'event' => $query->event->key(),
            'level' => $query->level,
        ];
    }

    /**
     * Lists the selectable events with their scoring rules and castle or square levels for the explorer filters.
     *
     * @return list<array{value: string, label: string, rules: string, levels: list<int>}>
     */
    private function eventOptions(): array
    {
        $options = [];

        foreach (EventRankingEvent::cases() as $event) {
            $options[] = [
                'value' => $event->key(),
                'label' => __('ui.rankings.events_names.'.$event->key()),
                'rules' => __('ui.rankings.events_rules.'.$event->key()),
                'levels' => $event->levels(),
            ];
        }

        return $options;
    }

    /**
     * Adds query state and pagination metadata to a serialized ranking page.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function basePayload(
        RankingBoard $board,
        CharacterRankingPage|GuildRankingPage|GensRankingPage|EventRankingPage $page,
        array $items,
        RankingDataRequest $request,
    ): array {
        $offset = ($page->page - 1) * $page->perPage;

        return [
            'board' => $board->value,
            'class_filter' => in_array($board, [RankingBoard::Guilds, RankingBoard::Gens, RankingBoard::Events], true)
                ? ''
                : (string) $request->input('class', ''),
            'search' => trim((string) $request->input('search', '')),
            'online_only' => ! in_array($board, [RankingBoard::Guilds, RankingBoard::Gens], true)
                && $request->boolean('online'),
            'items' => $items,
            'meta' => [
                'current_page' => $page->page,
                'last_page' => $page->lastPage,
                'per_page' => $page->perPage,
                'total' => $page->total,
                'from' => $page->total === 0 ? 0 : $offset + 1,
                'to' => min($offset + count($items), $page->total),
            ],
        ];
    }

    /**
     * Returns every version-supported class filter for the explorer.
     *
     * @return list<array{value: string, label: string, name: string}>
     */
    private function classFilters(): array
    {
        $filters = [];

        foreach ($this->versionProfile->classes() as $classDefinition) {
            $filters[] = $classDefinition->toFilterArray();
        }

        return $filters;
    }

    /**
     * Returns the public boards supported by the active version profile.
     *
     * @return list<string>
     */
    private function rankingBoards(): array
    {
        $boards = [
            RankingBoard::Overall->value,
            RankingBoard::PlayerKillers->value,
            RankingBoard::Guilds->value,
            RankingBoard::Staff->value,
        ];

        if ($this->versionProfile->capabilities()->castleSiege) {
            $boards[] = RankingBoard::CastleSiege->value;
        }

        if ($this->versionProfile->capabilities()->gens) {
            $boards[] = RankingBoard::Gens->value;
        }

        if ($this->versionProfile->capabilities()->eventRanking) {
            $boards[] = RankingBoard::Events->value;
        }

        if ($this->hallOfFameBoard->hasPeriods()) {
            $boards[] = RankingBoard::HallOfFame->value;
        }

        return $boards;
    }
}
