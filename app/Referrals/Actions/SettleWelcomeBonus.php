<?php

namespace App\Referrals\Actions;

use App\Economy\Actions\AdjustWalletBalance;
use App\Economy\WalletCurrency;
use App\Economy\WalletTransactionType;
use App\Models\WelcomeBonus;
use App\Referrals\InviteAssessment;
use App\Referrals\InviteEligibility;
use App\Referrals\InviteRejectionReason;
use App\Referrals\InviteRewardStatus;
use App\Referrals\ReferralSettings;
use Illuminate\Database\DatabaseManager;
use Ramsey\Uuid\Uuid;

/**
 * Checks one welcome bonus and pays it exactly once through the wallet.
 *
 * The payout is reserved and committed before the wallet is called. The wallet may write to the game
 * database, which no outer transaction can roll back, so an interrupted payout is finished by repeating
 * the wallet call with the same idempotency key instead of starting a new one.
 */
final readonly class SettleWelcomeBonus
{
    private const LEDGER_REASON = 'Welcome bonus';

    /**
     * Creates the action with the eligibility checks and the wallet boundary.
     */
    public function __construct(
        private DatabaseManager $database,
        private InviteEligibility $eligibility,
        private AdjustWalletBalance $adjustWalletBalance,
    ) {}

    /**
     * Moves the bonus as far as its conditions allow and returns its current state.
     */
    public function handle(WelcomeBonus $bonus, ReferralSettings $settings): WelcomeBonus
    {
        $currentBonus = $bonus->refresh();

        if ($currentBonus->status === InviteRewardStatus::Pending && $settings->welcomeEnabled) {
            $assessment = $this->eligibility->assessWelcomeBonus($currentBonus, $settings);
            $currentBonus = $this->reserve($currentBonus, $settings, $assessment);
        }

        if ($currentBonus->status === InviteRewardStatus::Paying) {
            return $this->pay($currentBonus);
        }

        return $currentBonus;
    }

    /**
     * Applies the assessment and the per-network limit under one lock.
     *
     * Every bonus of the same network is locked, so parallel checks cannot both take the last place.
     */
    private function reserve(
        WelcomeBonus $bonus,
        ReferralSettings $settings,
        InviteAssessment $assessment,
    ): WelcomeBonus {
        return $this->database->transaction(function () use ($bonus, $settings, $assessment): WelcomeBonus {
            $networkBonuses = WelcomeBonus::query()
                ->where('ip_hash', $bonus->ip_hash)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $lockedBonus = $networkBonuses->find($bonus->getKey());

            if ($lockedBonus->status !== InviteRewardStatus::Pending) {
                return $lockedBonus;
            }

            if ($assessment->waitReason !== null) {
                $lockedBonus->update(['waiting_for' => $assessment->waitReason]);

                return $lockedBonus;
            }

            $reservedPlaces = $networkBonuses
                ->whereIn('status', InviteRewardStatus::reserved())
                ->count();
            $rejectionReason = $assessment->rejectionReason;

            if ($rejectionReason === null && $reservedPlaces >= $settings->welcomeMaximumPerAddress) {
                $rejectionReason = InviteRejectionReason::AddressLimit;
            }

            if ($rejectionReason !== null) {
                $lockedBonus->update([
                    'status' => InviteRewardStatus::Rejected,
                    'waiting_for' => null,
                    'rejection_reason' => $rejectionReason,
                    'settings_snapshot' => $settings->toArray(),
                    'rejected_at' => now(),
                ]);

                return $lockedBonus;
            }

            $lockedBonus->update([
                'status' => InviteRewardStatus::Paying,
                'waiting_for' => null,
                'credits' => $settings->welcomeCredits,
                'settings_snapshot' => $settings->toArray(),
                'approved_at' => now(),
            ]);

            return $lockedBonus;
        }, attempts: 3);
    }

    /**
     * Adds the reserved Credits and confirms the payout; repeating it returns the first ledger entry.
     */
    private function pay(WelcomeBonus $bonus): WelcomeBonus
    {
        $transaction = $this->adjustWalletBalance->execute(
            accountId: $bonus->account_id,
            currency: WalletCurrency::Credits,
            type: WalletTransactionType::Reward,
            amount: $bonus->credits,
            reason: self::LEDGER_REASON,
            administratorId: null,
            idempotencyKey: Uuid::uuid5(
                Uuid::NAMESPACE_URL,
                'muonline-welcome-bonus:'.$bonus->public_id,
            )->toString(),
        );

        WelcomeBonus::query()
            ->whereKey($bonus->getKey())
            ->where('status', InviteRewardStatus::Paying)
            ->update([
                'status' => InviteRewardStatus::Paid,
                'wallet_transaction_id' => $transaction->getKey(),
                'paid_at' => now(),
            ]);

        return $bonus->refresh();
    }
}
