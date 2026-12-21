<?php

namespace Database\Factories;

use App\Models\WelcomeBonus;
use App\Referrals\AddressFingerprint;
use App\Referrals\InviteRewardStatus;
use App\Referrals\InviteWaitReason;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Builds welcome bonuses for tests.
 *
 * @extends Factory<WelcomeBonus>
 */
class WelcomeBonusFactory extends Factory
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
            'account_id' => fake()->unique()->regexify('[a-z0-9]{8}'),
            'ip_hash' => AddressFingerprint::for(fake()->unique()->ipv4()),
            'status' => InviteRewardStatus::Pending,
            'waiting_for' => InviteWaitReason::Email,
        ];
    }

    /**
     * Marks the bonus as already paid.
     */
    public function paid(int $credits = 50): static
    {
        return $this->state([
            'status' => InviteRewardStatus::Paid,
            'waiting_for' => null,
            'credits' => $credits,
            'approved_at' => now(),
            'paid_at' => now(),
        ]);
    }
}
