<?php

namespace App\Referrals\Actions;

use App\Models\Referral;
use App\Models\WelcomeBonus;
use App\Referrals\InviteRewardStatus;
use App\Referrals\ReferralSettingReader;
use App\Referrals\SettlementSummary;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

/**
 * Settles every open welcome bonus and invite, isolating failures so one account cannot stop the rest.
 */
final readonly class SettleInviteRewards
{
    private const CHUNK_SIZE = 200;

    /**
     * Creates the run with the live policy and the two payout actions.
     */
    public function __construct(
        private ReferralSettingReader $settingReader,
        private SettleWelcomeBonus $settleWelcomeBonus,
        private SettleReferral $settleReferral,
    ) {}

    /**
     * Checks all open rewards, or only those earned by one new account.
     */
    public function handle(?string $accountId = null): SettlementSummary
    {
        $settings = $this->settingReader->current();
        $statuses = [];
        $failedCount = 0;
        $bonuses = $this->openRewards(WelcomeBonus::query(), $settings->welcomeEnabled);
        $referrals = $this->openRewards(Referral::query(), $settings->referralEnabled);

        if ($accountId !== null) {
            $bonuses->where('account_id', $accountId);
            $referrals->where('invited_account_id', $accountId);
        }

        foreach ($bonuses->lazyById(self::CHUNK_SIZE) as $bonus) {
            try {
                $statuses[] = $this->settleWelcomeBonus->handle($bonus, $settings)->status;
            } catch (Throwable $exception) {
                report($exception);
                $failedCount++;
            }
        }

        foreach ($referrals->lazyById(self::CHUNK_SIZE) as $referral) {
            try {
                $statuses[] = $this->settleReferral->handle($referral, $settings)->status;
            } catch (Throwable $exception) {
                report($exception);
                $failedCount++;
            }
        }

        $settledStatuses = collect($statuses);

        return new SettlementSummary(
            checked: $settledStatuses->count() + $failedCount,
            paid: $settledStatuses->filter(fn (InviteRewardStatus $status): bool => $status === InviteRewardStatus::Paid)->count(),
            rejected: $settledStatuses->filter(fn (InviteRewardStatus $status): bool => $status === InviteRewardStatus::Rejected)->count(),
            failed: $failedCount,
        );
    }

    /**
     * Selects interrupted payouts always, and confirmed pending rewards only while the program is on.
     *
     * @template TModel of WelcomeBonus|Referral
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private function openRewards(Builder $query, bool $programEnabled): Builder
    {
        return $query->where(function (Builder $openQuery) use ($programEnabled): void {
            $openQuery->where('status', InviteRewardStatus::Paying);

            if (! $programEnabled) {
                return;
            }

            $openQuery->orWhere(function (Builder $pendingQuery): void {
                $pendingQuery
                    ->where('status', InviteRewardStatus::Pending)
                    ->whereHas('signup', function (Builder $signupQuery): void {
                        $signupQuery->whereNotNull('verified_at');
                    });
            });
        });
    }
}
