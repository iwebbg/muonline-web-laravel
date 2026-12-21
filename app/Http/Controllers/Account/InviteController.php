<?php

namespace App\Http\Controllers\Account;

use App\Auth\GameAccount;
use App\Http\Controllers\Controller;
use App\Models\Referral;
use App\Models\WelcomeBonus;
use App\Referrals\Actions\RecordAccountAddress;
use App\Referrals\InviteCodes;
use App\Referrals\InviteProgram;
use App\Referrals\InviteRewardStatus;
use App\Referrals\InviteStandings;
use App\Referrals\InviteTerms;
use App\Referrals\MaskedAccountName;
use App\Referrals\ReferralSettingReader;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Displays an account's invite link, rules, invited friends and earnings.
 */
final class InviteController extends Controller
{
    /**
     * Shows only invites sent by the signed-in account, with masked friend names.
     */
    public function __invoke(
        Request $request,
        ReferralSettingReader $settingReader,
        InviteCodes $inviteCodes,
        InviteTerms $terms,
        InviteProgram $program,
        InviteStandings $standings,
        RecordAccountAddress $recordAccountAddress,
    ): View {
        $account = $request->user();

        abort_unless($account instanceof GameAccount, 403);

        $settings = $settingReader->current();
        $recordAccountAddress->handle($account->username, $request->ip());
        $sentInvites = Referral::query()->where('referrer_account_id', $account->username);
        $invites = (clone $sentInvites)
            ->latest('id')
            ->paginate(20)
            ->through(fn (Referral $invite): array => [
                'name' => MaskedAccountName::mask($invite->invited_account_id),
                'status' => $invite->status,
                'detail' => $this->inviteDetail($invite, $terms->inviteCondition($settings)),
                'credits' => $invite->status === InviteRewardStatus::Paid ? $invite->referrer_credits : null,
                'date' => $invite->paid_at ?? $invite->created_at,
            ]);
        $paidInvites = (clone $sentInvites)->where('status', InviteRewardStatus::Paid);

        return view('account.invites', [
            'settings' => $settings,
            'inviteUrl' => $settings->referralEnabled
                ? route('invites.accept', ['code' => $inviteCodes->codeFor($account->username)])
                : null,
            'condition' => $terms->inviteCondition($settings),
            'rules' => $terms->rules($settings),
            'invites' => $invites,
            'totals' => [
                'invited' => (clone $sentInvites)->count(),
                'paid' => (clone $paidInvites)->count(),
                'credits' => (int) (clone $paidInvites)->sum('referrer_credits'),
            ],
            'welcomeBonus' => $this->welcomeBonus($account->username, $terms->welcomeCondition($settings), $settings->welcomeCredits),
            'contest' => $program->contest($settings),
            'standings' => $settings->referralEnabled ? $standings->publicTop($settings) : [],
            'ownFriends' => $standings->friendsFor($settings, $account->username),
        ]);
    }

    /**
     * Explains what a pending invite waits for or why it was refused.
     */
    private function inviteDetail(Referral $invite, string $condition): ?string
    {
        if ($invite->rejection_reason !== null) {
            return __('ui.invites.rejections.'.$invite->rejection_reason->value);
        }

        if ($invite->waiting_for !== null) {
            return __('ui.invites.waiting.'.$invite->waiting_for->value, ['condition' => $condition]);
        }

        return null;
    }

    /**
     * Summarizes the account's own welcome bonus, or null for accounts without one.
     *
     * @return array{status: InviteRewardStatus, credits: int, detail: string|null}|null
     */
    private function welcomeBonus(string $accountId, string $condition, int $currentCredits): ?array
    {
        $bonus = WelcomeBonus::query()->where('account_id', $accountId)->first();

        if (! $bonus instanceof WelcomeBonus) {
            return null;
        }

        $detail = $bonus->status === InviteRewardStatus::Pending ? Str::ucfirst($condition) : null;

        if ($bonus->rejection_reason !== null) {
            $detail = __('ui.invites.rejections.'.$bonus->rejection_reason->value);
        }

        return [
            'status' => $bonus->status,
            'credits' => $bonus->credits ?? $currentCredits,
            'detail' => $detail,
        ];
    }
}
