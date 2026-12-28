<?php

namespace App\Polls\Actions;

use App\Game\Contracts\AccountReadRepository;
use App\Models\Poll;
use App\Models\PollVote;
use App\Polls\Exceptions\PollVoteRejected;
use App\Polls\PollState;
use App\Polls\PollVoteBlockReason;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Records one final vote for a game account in an open poll.
 */
final readonly class CastPollVote
{
    /**
     * Creates the action with the read-only character reader of the game database.
     */
    public function __construct(
        private AccountReadRepository $accountReadRepository,
    ) {}

    /**
     * Stores the vote once the poll is open, the answer belongs to it and a character qualifies.
     *
     * A vote cannot be changed: a second vote is refused, and the unique
     * poll_id + account_id index refuses it even when two requests race.
     *
     * @throws PollVoteRejected When the poll, the answer, an earlier vote or the requirement refuses it.
     */
    public function execute(string $accountId, Poll $poll, int $optionId): PollVote
    {
        if ($poll->stateAt(CarbonImmutable::now()) !== PollState::Active) {
            throw new PollVoteRejected(PollVoteBlockReason::PollNotActive);
        }

        $optionBelongsToPoll = $poll->options()->whereKey($optionId)->exists();

        if (! $optionBelongsToPoll) {
            throw new PollVoteRejected(PollVoteBlockReason::InvalidOption);
        }

        $alreadyVoted = PollVote::query()
            ->where('poll_id', $poll->getKey())
            ->where('account_id', $accountId)
            ->exists();

        if ($alreadyVoted) {
            throw new PollVoteRejected(PollVoteBlockReason::AlreadyVoted);
        }

        if (! $this->meetsRequirement($accountId, $poll)) {
            throw new PollVoteRejected(PollVoteBlockReason::RequirementNotMet);
        }

        try {
            return PollVote::query()->create([
                'poll_id' => $poll->getKey(),
                'poll_option_id' => $optionId,
                'account_id' => $accountId,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new PollVoteRejected(PollVoteBlockReason::AlreadyVoted);
        }
    }

    /**
     * Reports whether at least one of the account's characters reaches the poll's minimum.
     */
    private function meetsRequirement(string $accountId, Poll $poll): bool
    {
        foreach ($this->accountReadRepository->charactersFor($accountId) as $character) {
            if ($poll->requirement_type->isMetBy($character, $poll->requirement_value)) {
                return true;
            }
        }

        return false;
    }
}
