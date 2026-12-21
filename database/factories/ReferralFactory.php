<?php

namespace Database\Factories;

use App\Models\Referral;
use App\Referrals\InviteRewardStatus;
use App\Referrals\InviteWaitReason;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Builds friend invites for tests.
 *
 * @extends Factory<Referral>
 */
class ReferralFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => (string) Str::uuid(),
            'invited_account_id' => fake()->unique()->regexify('[a-z0-9]{8}'),
            'referrer_account_id' => fake()->unique()->regexify('[a-z0-9]{8}'),
            'status' => InviteRewardStatus::Pending,
            'waiting_for' => InviteWaitReason::Email,
        ];
    }

    /**
     * Marks the invite as paid at the given moment.
     */
    public function paid(?DateTimeInterface $paidAt = null): static
    {
        return $this->state([
            'status' => InviteRewardStatus::Paid,
            'waiting_for' => null,
            'referrer_credits' => 100,
            'invited_credits' => 50,
            'approved_at' => $paidAt ?? now(),
            'paid_at' => $paidAt ?? now(),
        ]);
    }
}
