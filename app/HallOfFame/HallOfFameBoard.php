<?php

namespace App\HallOfFame;

use App\Game\Contracts\RealmReadRepository;
use App\Models\HallOfFameEntry;
use App\Models\HallOfFamePeriod;
use Illuminate\Support\Collection;

/**
 * Reads the public Hall of Fame periods and enriches their heroes with live character data.
 */
final readonly class HallOfFameBoard
{
    /**
     * Creates the board with the active game version's public character reader.
     */
    public function __construct(
        private RealmReadRepository $realmReadRepository,
    ) {}

    /**
     * Reports whether at least one period has been published.
     */
    public function hasPeriods(): bool
    {
        return HallOfFamePeriod::query()->exists();
    }

    /**
     * Returns the period with the most recent end date, or null when none exists.
     */
    public function latestPeriod(): ?HallOfFamePeriod
    {
        return HallOfFamePeriod::query()
            ->orderByDesc('date_to')
            ->orderByDesc('date_from')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Lists every period, newest first, as selectable date ranges.
     *
     * @return Collection<int, HallOfFamePeriod>
     */
    public function periods(): Collection
    {
        return HallOfFamePeriod::query()
            ->orderByDesc('date_to')
            ->orderByDesc('date_from')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Formats a period as "DD.MM.YYYY - DD.MM.YYYY".
     */
    public function periodLabel(HallOfFamePeriod $period): string
    {
        return $period->date_from->format('d.m.Y').' - '.$period->date_to->format('d.m.Y');
    }

    /**
     * Returns a period's placements in order, optionally narrowed by a name search.
     *
     * @return Collection<int, HallOfFameEntry>
     */
    public function matchingEntries(HallOfFamePeriod $period, string $search = ''): Collection
    {
        $needle = mb_strtolower(trim($search));

        return $period->entries->filter(
            static fn (HallOfFameEntry $entry): bool => $needle === ''
                || str_contains(mb_strtolower($entry->character_name), $needle),
        )->values();
    }

    /**
     * Returns a period's heroes in placement order, enriched with live character data.
     *
     * Only the requested window is looked up in the game database. Heroes whose
     * character no longer exists keep their position with empty game data.
     *
     * @return list<array{rank: int, name: string, class: string, class_abbreviation: string, image: string, imagePosition: string, level: int, resets: int, grand_resets: int, online: bool, profile_url: string|null}>
     */
    public function heroes(HallOfFamePeriod $period, string $search = '', int $offset = 0, ?int $limit = null): array
    {
        $heroes = [];
        $entries = $this->matchingEntries($period, $search)->slice($offset, $limit);

        foreach ($entries as $entry) {
            $profile = $this->realmReadRepository->publicCharacter($entry->character_name);

            $heroes[] = [
                'rank' => $entry->position,
                'name' => $entry->character_name,
                'class' => $profile?->className ?? '',
                'class_abbreviation' => '',
                'image' => $profile?->image ?? '',
                'imagePosition' => $profile?->imagePosition ?? 'center top',
                'level' => $profile?->displayLevel() ?? 0,
                'resets' => $profile?->resets ?? 0,
                'grand_resets' => $profile?->grandResets ?? 0,
                'online' => $profile?->online ?? false,
                'profile_url' => $profile === null
                    ? null
                    : route('characters.show', $entry->character_name),
            ];
        }

        return $heroes;
    }
}
