<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterInviteRewardsRequest;
use App\Http\Requests\Admin\RejectInviteRewardRequest;
use App\Models\Administrator;
use App\Models\Referral;
use App\Models\WelcomeBonus;
use App\Referrals\Actions\RejectInviteReward;
use App\Referrals\InviteProgram;
use App\Referrals\InviteRewardStatus;
use App\Referrals\InviteStandings;
use App\Referrals\ReferralSettingReader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Displays every friend invite and welcome bonus and lets administrators refuse suspicious ones.
 */
final class InviteRewardController extends Controller
{
    private const STANDINGS_LIMIT = 20;

    /**
     * Shows the filtered list next to the totals and the ranking used for prizes.
     */
    public function index(
        FilterInviteRewardsRequest $request,
        ReferralSettingReader $settingReader,
        InviteProgram $program,
        InviteStandings $standings,
    ): View {
        $settings = $settingReader->current();
        $showsBonuses = $request->showsWelcomeBonuses();
        $query = $showsBonuses ? WelcomeBonus::query() : Referral::query();
        $accountColumns = $showsBonuses
            ? ['account_id']
            : ['invited_account_id', 'referrer_account_id'];

        return view('admin.invites', [
            'showsBonuses' => $showsBonuses,
            'rewards' => $this->filter($query, $request, $accountColumns)
                ->with('reviewer')
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
            'filters' => [
                'search' => $request->search(),
                'status' => $request->status()?->value ?? '',
                'reason' => $request->reason()?->value ?? '',
                'dateFrom' => $request->string('date_from')->toString(),
                'dateTo' => $request->string('date_to')->toString(),
            ],
            'totals' => $this->totals(),
            'standings' => $standings->top($settings, self::STANDINGS_LIMIT),
            'contest' => $program->contest($settings),
        ]);
    }

    /**
     * Refuses one pending friend invite.
     */
    public function rejectReferral(
        RejectInviteRewardRequest $request,
        Referral $referral,
        RejectInviteReward $rejectInviteReward,
    ): RedirectResponse {
        return $this->reject($request, $referral, $rejectInviteReward);
    }

    /**
     * Refuses one pending welcome bonus.
     */
    public function rejectWelcomeBonus(
        RejectInviteRewardRequest $request,
        WelcomeBonus $welcomeBonus,
        RejectInviteReward $rejectInviteReward,
    ): RedirectResponse {
        return $this->reject($request, $welcomeBonus, $rejectInviteReward);
    }

    /**
     * Applies the refusal and reports rewards that were settled in the meantime.
     */
    private function reject(
        RejectInviteRewardRequest $request,
        WelcomeBonus|Referral $reward,
        RejectInviteReward $rejectInviteReward,
    ): RedirectResponse {
        $administrator = $request->user('admin');

        abort_unless($administrator instanceof Administrator, 403);

        $rejected = $rejectInviteReward->handle(
            reward: $reward,
            administrator: $administrator,
            note: $request->string('note')->trim()->toString(),
        );

        if (! $rejected) {
            return back()->withErrors(['reward' => __('ui.invites.admin.already_settled')]);
        }

        return back()->with('status', __('ui.invites.admin.rejected'));
    }

    /**
     * Applies the account, state, reason and date filters shared by both lists.
     *
     * @template TModel of WelcomeBonus|Referral
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $accountColumns
     * @return Builder<TModel>
     */
    private function filter(
        Builder $query,
        FilterInviteRewardsRequest $request,
        array $accountColumns,
    ): Builder {
        $search = $request->search();
        $status = $request->status();
        $reason = $request->reason();
        $dateFrom = $request->dateFrom();
        $dateTo = $request->dateTo();

        if ($search !== '') {
            $query->where(function (Builder $accountQuery) use ($accountColumns, $search): void {
                foreach ($accountColumns as $accountColumn) {
                    $accountQuery->orWhereLike($accountColumn, '%'.$search.'%');
                }
            });
        }

        if ($status !== null) {
            $query->where('status', $status);
        }

        if ($reason !== null) {
            $query->where('rejection_reason', $reason);
        }

        if ($dateFrom !== null) {
            $query->where('created_at', '>=', $dateFrom);
        }

        if ($dateTo !== null) {
            $query->where('created_at', '<', $dateTo);
        }

        return $query;
    }

    /**
     * Counts all invites and the Credits given by both programs.
     *
     * @return array{invites: int, paidInvites: int, inviteCredits: int, bonuses: int, bonusCredits: int}
     */
    private function totals(): array
    {
        $paidInvites = Referral::query()->where('status', InviteRewardStatus::Paid);
        $paidBonuses = WelcomeBonus::query()->where('status', InviteRewardStatus::Paid);
        $referrerCredits = (int) (clone $paidInvites)->sum('referrer_credits');
        $invitedCredits = (int) (clone $paidInvites)->sum('invited_credits');

        return [
            'invites' => Referral::query()->count(),
            'paidInvites' => (clone $paidInvites)->count(),
            'inviteCredits' => $referrerCredits + $invitedCredits,
            'bonuses' => (clone $paidBonuses)->count(),
            'bonusCredits' => (int) (clone $paidBonuses)->sum('credits'),
        ];
    }
}
