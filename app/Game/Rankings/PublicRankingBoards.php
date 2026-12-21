<?php

namespace App\Game\Rankings;

use App\Game\Versions\Contracts\GameVersionProfile;
use App\HallOfFame\HallOfFameBoard;

/**
 * Lists the leaderboards the active game version offers and names their tabs.
 */
final readonly class PublicRankingBoards
{
    /**
     * Creates the list with the active game version and the published Hall of Fame periods.
     */
    public function __construct(
        private GameVersionProfile $versionProfile,
        private HallOfFameBoard $hallOfFameBoard,
    ) {}

    /**
     * Returns the available board keys in tab order.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        $capabilities = $this->versionProfile->capabilities();
        $boards = [
            RankingBoard::Overall->value,
            RankingBoard::PlayerKillers->value,
            RankingBoard::Guilds->value,
            RankingBoard::Staff->value,
        ];

        if ($capabilities->castleSiege) {
            $boards[] = RankingBoard::CastleSiege->value;
        }

        if ($capabilities->gens) {
            $boards[] = RankingBoard::Gens->value;
        }

        if ($capabilities->eventRanking) {
            $boards[] = RankingBoard::Events->value;
        }

        if ($this->hallOfFameBoard->hasPeriods()) {
            $boards[] = RankingBoard::HallOfFame->value;
        }

        return $boards;
    }

    /**
     * Returns the available boards with their tab names.
     *
     * The board of administrator-chosen heroes is named after its periods when the server also has its
     * own hall of fame, so two tabs never share one name.
     *
     * @return array<string, string>
     */
    public function labels(): array
    {
        $labels = [];

        foreach ($this->keys() as $board) {
            $labels[$board] = __('ui.rankings.'.$board);
        }

        $hasHeroPeriods = array_key_exists(RankingBoard::HallOfFame->value, $labels);

        if ($hasHeroPeriods && $this->versionProfile->capabilities()->weeklyContest) {
            $labels[RankingBoard::HallOfFame->value] = __('ui.contest.heroes_by_period');
        }

        return $labels;
    }
}
