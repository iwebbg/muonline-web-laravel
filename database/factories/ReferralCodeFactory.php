<?php

namespace Database\Factories;

use App\Models\ReferralCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds invite codes for tests.
 *
 * @extends Factory<ReferralCode>
 */
class ReferralCodeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => fake()->unique()->regexify('[a-z0-9]{8}'),
            'code' => fake()->unique()->regexify('[a-hj-km-np-z2-9]{8}'),
        ];
    }
}
