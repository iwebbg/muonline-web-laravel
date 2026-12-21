<?php

namespace Database\Factories;

use App\Models\AccountSignup;
use App\Referrals\AddressFingerprint;
use App\Referrals\EmailIdentity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds confirmed account registrations for tests.
 *
 * @extends Factory<AccountSignup>
 */
class AccountSignupFactory extends Factory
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
            'ip_hash' => AddressFingerprint::for(fake()->unique()->ipv4()),
            'email_domain' => 'example.com',
            'email_hash' => EmailIdentity::fingerprint(fake()->unique()->safeEmail()),
            'registered_at' => now(),
            'verified_at' => now(),
        ];
    }

    /**
     * Leaves the email address unconfirmed.
     */
    public function unverified(): static
    {
        return $this->state(['verified_at' => null]);
    }
}
