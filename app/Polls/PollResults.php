<?php

namespace App\Polls;

use App\Models\Poll;
use App\Models\PollVote;

/**
 * Counts the votes of one poll per answer.
 */
final class PollResults
{
    /**
     * Returns the vote count and share of every answer, in display order, and the total.
     *
     * @return array{total: int, options: list<array{id: int, label: string, votes: int, percent: int}>}
     */
    public function for(Poll $poll, string $locale): array
    {
        $votesByOption = PollVote::query()
            ->where('poll_id', $poll->getKey())
            ->selectRaw('poll_option_id, COUNT(*) as aggregate_votes')
            ->groupBy('poll_option_id')
            ->pluck('aggregate_votes', 'poll_option_id');
        $total = (int) $votesByOption->sum();
        $options = [];

        foreach ($poll->options as $option) {
            $votes = (int) ($votesByOption[$option->getKey()] ?? 0);

            $options[] = [
                'id' => (int) $option->getKey(),
                'label' => $option->localizedLabel($locale),
                'votes' => $votes,
                'percent' => $total === 0 ? 0 : (int) round($votes * 100 / $total),
            ];
        }

        return [
            'total' => $total,
            'options' => $options,
        ];
    }
}
