<?php

namespace App\Referrals\Actions;

use App\Economy\Actions\AdjustWalletBalance;
use App\Economy\WalletCurrency;
use App\Economy\WalletTransactionType;
use App\Models\Referral;
use App\Referrals\InviteAssessment;
use App\Referrals\InviteEligibility;
use App\Referrals\InviteRejectionReason;
use App\Referrals\InviteRewardStatus;
use App\Referrals\InviteWaitReason;
use App\Referrals\ReferralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Collection;
use Ramsey\Uuid\Uuid;

/**
 * Checks one invite and pays both friends exactly once through the wallet.
 *
 * The payout is reserved and committed before the wallet is called. The wallet may write to the game
 * database, which no outer transaction can roll back, so an interrupted payout is finished by repeating
 * the wallet calls with the same idempotency keys instead of starting new ones.
 */
final readonly class SettleReferral
{
    private const REFERRER_LEDGER_REASON = 'Invited a friend';

    private const INVITED_LEDGER_REASON = 'Joined by invitation';

    /**
     * Creates the action with the eligibility checks and the wallet boundary.
     */
    public function __construct(
        private DatabaseManager $database,
        private InviteEligibility $eligibility,
        private AdjustWalletBalance $adjustWalletBalance,
    ) {}

    /**
     * Moves the invite as far as its conditions allow and returns its current state.
     */
    public function handle(Referral $referral, ReferralSettings $settings): Referral
    {
        $currentReferral = $referral->refresh();

        if ($currentReferral->status === InviteRewardStatus::Pending && $settings->referralEnabled) {
            $assessment = $this->eligibility->assessReferral($currentReferral, $settings);
            $currentReferral = $this->reserve($currentReferral, $settings, $assessment);
        }

        if ($currentReferral->status === InviteRewardStatus::Paying) {
            return $this->pay($currentReferral);
        }

        return $currentReferral;
    }

    /**
     * Applies the assessment and the referrer's limits under one lock.
     *
     * Every invite of the same referrer is locked, so parallel checks cannot both take the last place.
     */
    private function reserve(
        Referral $referral,
        ReferralSettings $settings,
        InviteAssessment $assessment,
    ): Referral {
        return $this->database->transaction(function () use ($referral, $settings, $assessment): Referral {
            $referrerInvites = Referral::query()
                ->where('referrer_account_id', $referral->referrer_account_id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $lockedReferral = $referrerInvites->find($referral->getKey());

            if ($lockedReferral->status !== InviteRewardStatus::Pending) {
                return $lockedReferral;
            }

            $finalAssessment = $assessment;

            if ($assessment->waitReason === null && $assessment->rejectionReason === null) {
                $finalAssessment = $this->assessReferrerLimits($referrerInvites, $settings);
            }

            if ($finalAssessment->waitReason !== null) {
                $lockedReferral->update(['waiting_for' => $finalAssessment->waitReason]);

                return $lockedReferral;
            }

            if ($finalAssessment->rejectionReason !== null) {
                $lockedReferral->update([
                    'status' => InviteRewardStatus::Rejected,
                    'waiting_for' => null,
                    'rejection_reason' => $finalAssessment->rejectionReason,
                    'settings_snapshot' => $settings->toArray(),
                    'rejected_at' => now(),
                ]);

                return $lockedReferral;
            }

            $lockedReferral->update([
                'status' => InviteRewardStatus::Paying,
                'waiting_for' => null,
                'referrer_credits' => $settings->referrerCredits,
                'invited_credits' => $settings->invitedCredits,
                'settings_snapshot' => $settings->toArray(),
                'approved_at' => now(),
            ]);

            return $lockedReferral;
        }, attempts: 3);
    }

    /**
     * Refuses invites over the total limit and postpones invites over today's limit.
     *
     * @param  Collection<int, Referral>  $referrerInvites
     */
    private function assessReferrerLimits(
        Collection $referrerInvites,
        ReferralSettings $settings,
    ): InviteAssessment {
        $reservedInvites = $referrerInvites->whereIn('status', InviteRewardStatus::reserved());

        if ($reservedInvites->count() >= $settings->maximumPaidInvites) {
            return InviteAssessment::rejected(InviteRejectionReason::ReferrerLimit);
        }

        $today = CarbonImmutable::now((string) config('game.event_timezone'))->startOfDay();
        $invitesToday = $reservedInvites->filter(
            fn (Referral $invite): bool => $invite->approved_at?->greaterThanOrEqualTo($today) ?? false,
        );

        if ($invitesToday->count() >= $settings->dailyPaidInvites) {
            return InviteAssessment::waitingFor(InviteWaitReason::DailyLimit);
        }

        return InviteAssessment::eligible();
    }

    /**
     * Adds both reserved amounts and confirms the payout; repeating it returns the first ledger entries.
     */
    private function pay(Referral $referral): Referral
    {
        $referrerTransactionId = $this->reward(
            accountId: $referral->referrer_account_id,
            credits: $referral->referrer_credits,
            reason: self::REFERRER_LEDGER_REASON,
            idempotencyName: 'muonline-invite-referrer:'.$referral->public_id,
        );
        $invitedTransactionId = $this->reward(
            accountId: $referral->invited_account_id,
            credits: $referral->invited_credits,
            reason: self::INVITED_LEDGER_REASON,
            idempotencyName: 'muonline-invite-invited:'.$referral->public_id,
        );

        Referral::query()
            ->whereKey($referral->getKey())
            ->where('status', InviteRewardStatus::Paying)
            ->update([
                'status' => InviteRewardStatus::Paid,
                'referrer_wallet_transaction_id' => $referrerTransactionId,
                'invited_wallet_transaction_id' => $invitedTransactionId,
                'paid_at' => now(),
            ]);

        return $referral->refresh();
    }

    /**
     * Adds one reward and returns its ledger entry, or null when this side earns nothing.
     */
    private function reward(
        string $accountId,
        int $credits,
        string $reason,
        string $idempotencyName,
    ): ?int {
        if ($credits === 0) {
            return null;
        }

        $transaction = $this->adjustWalletBalance->execute(
            accountId: $accountId,
            currency: WalletCurrency::Credits,
            type: WalletTransactionType::Reward,
            amount: $credits,
            reason: $reason,
            administratorId: null,
            idempotencyKey: Uuid::uuid5(Uuid::NAMESPACE_URL, $idempotencyName)->toString(),
        );

        return $transaction->getKey();
    }
}
