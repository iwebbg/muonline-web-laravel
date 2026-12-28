<?php

namespace App\Polls;

use App\Auth\GameAccount;
use App\Game\Contracts\AccountReadRepository;
use App\Models\Poll;
use App\Models\PollVote;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

/**
 * Prepares the poll card shown on the home page and the account dashboard.
 *
 * The card shows the open poll. When none is open it shows the poll that
 * closed most recently, for two weeks, with its results. Counts are never
 * included while a poll is open, so players cannot follow the crowd.
 */
final readonly class PollBoard
{
    private const CLOSED_POLL_VISIBLE_DAYS = 14;

    /**
     * Creates the board with the read-only character reader of the game database.
     */
    public function __construct(
        private AccountReadRepository $accountReadRepository,
        private PollResults $pollResults,
    ) {}

    /**
     * Returns the card data for the given visitor, or null when there is no poll to show.
     *
     * @return array{id: int, question: string, state: string, endsAt: string, options: list<array{id: int, label: string}>, voteUrl: string, signedIn: bool, votedOptionId: int|null, eligible: bool|null, requirement: string, results: array{total: int, options: list<array{id: int, label: string, votes: int, percent: int}>}|null}|null
     */
    public function cardFor(?GameAccount $account): ?array
    {
        if (! Schema::hasTable('polls')) {
            return null;
        }

        $now = CarbonImmutable::now();
        $poll = $this->pollToShow($now);

        if (! $poll instanceof Poll) {
            return null;
        }

        $locale = app()->getLocale();
        $state = $poll->stateAt($now);
        $votedOptionId = $account === null
            ? null
            : PollVote::query()
                ->where('poll_id', $poll->getKey())
                ->where('account_id', $account->username)
                ->value('poll_option_id');
        $options = [];

        foreach ($poll->options as $option) {
            $options[] = [
                'id' => (int) $option->getKey(),
                'label' => $option->localizedLabel($locale),
            ];
        }

        return [
            'id' => (int) $poll->getKey(),
            'question' => $poll->localizedQuestion($locale),
            'state' => $state->value,
            'endsAt' => $poll->ends_at->setTimezone((string) config('game.content_timezone'))->format('Y-m-d H:i'),
            'options' => $options,
            'voteUrl' => route('polls.votes.store', $poll),
            'signedIn' => $account !== null,
            'votedOptionId' => $votedOptionId === null ? null : (int) $votedOptionId,
            'eligible' => $account !== null && $state === PollState::Active && $votedOptionId === null
                ? $this->isEligible($account, $poll)
                : null,
            'requirement' => __('ui.polls.requirements.'.$poll->requirement_type->value, [
                'minimum' => number_format($poll->requirement_value),
            ]),
            'results' => $state === PollState::Closed
                ? $this->pollResults->for($poll, $locale)
                : null,
        ];
    }

    /**
     * Picks the open poll that started last, or else the poll that closed most recently.
     */
    private function pollToShow(CarbonImmutable $now): ?Poll
    {
        $activePoll = Poll::query()
            ->activeAt($now)
            ->with('options')
            ->latest('starts_at')
            ->first();

        if ($activePoll instanceof Poll) {
            return $activePoll;
        }

        $visibleSince = $now->subDays(self::CLOSED_POLL_VISIBLE_DAYS);

        return Poll::query()
            ->with('options')
            ->where(function (Builder $query) use ($now, $visibleSince): void {
                $query
                    ->where(function (Builder $closedByAdministrator) use ($visibleSince): void {
                        $closedByAdministrator
                            ->whereNotNull('closed_at')
                            ->where('closed_at', '>=', $visibleSince);
                    })
                    ->orWhere(function (Builder $endedOnTime) use ($now, $visibleSince): void {
                        $endedOnTime
                            ->whereNull('closed_at')
                            ->where('ends_at', '<=', $now)
                            ->where('ends_at', '>=', $visibleSince);
                    });
            })
            ->latest('ends_at')
            ->first();
    }

    /**
     * Reports whether a character of the account reaches the minimum.
     *
     * This only shapes the card. When the game database cannot be read the
     * answer is unknown, the form stays usable and the vote is checked again.
     */
    private function isEligible(GameAccount $account, Poll $poll): ?bool
    {
        try {
            foreach ($this->accountReadRepository->charactersFor($account->username) as $character) {
                if ($poll->requirement_type->isMetBy($character, $poll->requirement_value)) {
                    return true;
                }
            }
        } catch (QueryException) {
            return null;
        }

        return false;
    }
}
