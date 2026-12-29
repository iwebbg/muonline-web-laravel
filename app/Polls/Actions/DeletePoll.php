<?php

namespace App\Polls\Actions;

use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use Illuminate\Support\Facades\DB;

/**
 * Deletes one poll, for example one created by mistake, together with its answers and votes.
 */
final class DeletePoll
{
    /**
     * Removes the votes, answers and poll in one transaction; votes go first
     * because their foreign keys do not cascade.
     */
    public function execute(Poll $poll): void
    {
        DB::transaction(function () use ($poll): void {
            PollVote::query()->where('poll_id', $poll->getKey())->delete();
            PollOption::query()->where('poll_id', $poll->getKey())->delete();
            Poll::query()->whereKey($poll->getKey())->delete();
        });
    }
}
