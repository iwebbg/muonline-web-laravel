<?php

namespace App\Http\Controllers;

use App\Auth\GameAccount;
use App\Models\Poll;
use App\Polls\Actions\CastPollVote;
use App\Polls\Exceptions\PollVoteRejected;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Casts the signed-in account's vote in one poll.
 */
final class PollVoteController extends Controller
{
    /**
     * Records the chosen answer and returns to the page the vote came from.
     */
    public function __invoke(Request $request, Poll $poll, CastPollVote $castPollVote): RedirectResponse
    {
        $account = $request->user();

        abort_unless($account instanceof GameAccount, 403);

        $validated = $request->validate([
            'poll_option_id' => ['required', 'integer'],
        ]);

        try {
            $castPollVote->execute(
                accountId: $account->username,
                poll: $poll,
                optionId: (int) $validated['poll_option_id'],
            );
        } catch (PollVoteRejected $exception) {
            return back()->withErrors([
                'poll' => __('ui.polls.errors.'.$exception->reason->value),
            ]);
        }

        return back()->with('pollStatus', __('ui.polls.vote_recorded'));
    }
}
