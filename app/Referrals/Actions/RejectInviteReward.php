<?php

namespace App\Referrals\Actions;

use App\Models\Administrator;
use App\Models\Referral;
use App\Models\WelcomeBonus;
use App\Referrals\InviteRejectionReason;
use App\Referrals\InviteRewardStatus;
use Illuminate\Database\DatabaseManager;

/**
 * Records an administrator's refusal of a suspicious reward that has not been paid yet.
 */
final readonly class RejectInviteReward
{
    /**
     * Creates the action with the application database transaction boundary.
     */
    public function __construct(private DatabaseManager $database) {}

    /**
     * Refuses a pending reward and returns false when it was already paid, reserved or refused.
     */
    public function handle(
        WelcomeBonus|Referral $reward,
        Administrator $administrator,
        string $note,
    ): bool {
        return $this->database->transaction(function () use ($reward, $administrator, $note): bool {
            $lockedReward = $reward->newQuery()
                ->lockForUpdate()
                ->findOrFail($reward->getKey());

            if ($lockedReward->status !== InviteRewardStatus::Pending) {
                return false;
            }

            return $lockedReward->update([
                'status' => InviteRewardStatus::Rejected,
                'waiting_for' => null,
                'rejection_reason' => InviteRejectionReason::Manual,
                'review_note' => $note,
                'reviewed_by_administrator_id' => $administrator->getKey(),
                'rejected_at' => now(),
            ]);
        }, attempts: 3);
    }
}
