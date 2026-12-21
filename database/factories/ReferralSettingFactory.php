<?php

namespace Database\Factories;

use App\Models\ReferralSetting;
use App\Referrals\ReferralSettings;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds an active invite policy with both programs switched on.
 *
 * @extends Factory<ReferralSetting>
 */
class ReferralSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'settings' => $this->policy([]),
            'revision' => 1,
            'updated_by_administrator_id' => null,
        ];
    }

    /**
     * Overrides selected policy values by their field name.
     *
     * @param  array<string, mixed>  $values
     */
    public function withPolicy(array $values): static
    {
        return $this->state(fn (): array => ['settings' => $this->policy($values)]);
    }

    /**
     * Combines the defaults, both switches and the requested values.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function policy(array $values): array
    {
        return ReferralSettings::fromArray([
            'welcomeEnabled' => true,
            'referralEnabled' => true,
            ...$values,
        ])->toArray();
    }
}
