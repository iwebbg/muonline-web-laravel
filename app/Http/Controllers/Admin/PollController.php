<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePollRequest;
use App\Models\Administrator;
use App\Models\Poll;
use App\Polls\Actions\ClosePoll;
use App\Polls\Actions\DeletePoll;
use App\Polls\Actions\SavePoll;
use App\Polls\PollResults;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Manages account polls: create, edit, close, delete and read the results.
 */
final class PollController extends Controller
{
    /**
     * Lists every poll with its state and vote total, next to the form for a new one.
     */
    public function index(): View
    {
        $polls = Poll::query()
            ->withCount('votes')
            ->latest('starts_at')
            ->paginate(20);

        return view('admin.polls.index', [
            'polls' => $polls,
            'now' => CarbonImmutable::now(),
        ]);
    }

    /**
     * Creates one poll with its answers.
     */
    public function store(SavePollRequest $request, SavePoll $savePoll): RedirectResponse
    {
        $poll = $savePoll->execute(
            poll: null,
            attributes: $request->pollAttributes(),
            options: $request->pollOptions(),
            administrator: $this->administrator($request),
        );

        return redirect()
            ->route('admin.polls.edit', $poll)
            ->with('status', __('ui.admin.poll_created'));
    }

    /**
     * Shows the edit form of one poll.
     */
    public function edit(Poll $poll): View
    {
        $poll->load('options')->loadCount('votes');

        return view('admin.polls.edit', [
            'poll' => $poll,
            'state' => $poll->stateAt(CarbonImmutable::now()),
        ]);
    }

    /**
     * Saves the edited question, answers, time window and requirement.
     */
    public function update(SavePollRequest $request, Poll $poll, SavePoll $savePoll): RedirectResponse
    {
        $savePoll->execute(
            poll: $poll,
            attributes: $request->pollAttributes(),
            options: $request->pollOptions(),
            administrator: $this->administrator($request),
        );

        return back()->with('status', __('ui.admin.poll_updated'));
    }

    /**
     * Closes the poll now, so it stops accepting votes and players see its results.
     */
    public function close(Request $request, Poll $poll, ClosePoll $closePoll): RedirectResponse
    {
        $closePoll->execute($poll, $this->administrator($request));

        return back()->with('status', __('ui.admin.poll_closed'));
    }

    /**
     * Deletes the poll with its answers and votes, then returns to the poll list.
     */
    public function destroy(Poll $poll, DeletePoll $deletePoll): RedirectResponse
    {
        $deletePoll->execute($poll);

        return redirect()
            ->route('admin.polls.index')
            ->with('status', __('ui.admin.poll_deleted'));
    }

    /**
     * Shows the vote count of every answer and the total; administrators see it at any time.
     */
    public function results(Poll $poll, PollResults $pollResults): View
    {
        $poll->load('options');

        return view('admin.polls.results', [
            'poll' => $poll,
            'state' => $poll->stateAt(CarbonImmutable::now()),
            'results' => $pollResults->for($poll, app()->getLocale()),
        ]);
    }

    /**
     * Returns the signed-in administrator.
     */
    private function administrator(Request $request): Administrator
    {
        $administrator = $request->user('admin');

        abort_unless($administrator instanceof Administrator, 403);

        return $administrator;
    }
}
