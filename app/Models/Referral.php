<?php

namespace App\Models;

use App\Database\Casts\LowercaseUuid;
use App\Referrals\InviteRejectionReason;
use App\Referrals\InviteRewardStatus;
use App\Referrals\InviteWaitReason;
use Database\Factories\ReferralFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Records the permanent link between an invited account and its referrer, with the audit of its payout.
 */
#[Fillable([
    'public_id',
    'invited_account_id',
    'referrer_account_id',
    'status',
    'waiting_for',
    'rejection_reason',
    'review_note',
    'referrer_credits',
    'invited_credits',
    'settings_snapshot',
    'referrer_wallet_transaction_id',
    'invited_wallet_transaction_id',
    'reviewed_by_administrator_id',
    'approved_at',
    'paid_at',
    'rejected_at',
])]
final class Referral extends Model
{
    /** @use HasFactory<ReferralFactory> */
    use HasFactory;

    /**
     * Returns the registration of the invited account.
     *
     * @return BelongsTo<AccountSignup, $this>
     */
    public function signup(): BelongsTo
    {
        return $this->belongsTo(AccountSignup::class, 'invited_account_id', 'account_id');
    }

    /**
     * Returns the administrator who refused the invite by hand.
     *
     * @return BelongsTo<Administrator, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Administrator::class, 'reviewed_by_administrator_id');
    }

    /**
     * Uses the random public identifier in review routes instead of a sequence number.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Casts the payout state and timestamps to stable domain values.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'public_id' => LowercaseUuid::class,
            'status' => InviteRewardStatus::class,
            'waiting_for' => InviteWaitReason::class,
            'rejection_reason' => InviteRejectionReason::class,
            'referrer_credits' => 'integer',
            'invited_credits' => 'integer',
            'settings_snapshot' => 'array',
            'approved_at' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
            'rejected_at' => 'immutable_datetime',
        ];
    }
}
