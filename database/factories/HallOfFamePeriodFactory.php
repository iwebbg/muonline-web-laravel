<?php

namespace Database\Factories;

use App\Models\HallOfFamePeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HallOfFamePeriod>
 */
class HallOfFamePeriodFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $dateFrom = fake()->dateTimeBetween('-60 days', '-8 days');

        return [
            'date_from' => $dateFrom->format('Y-m-d'),
            'date_to' => (clone $dateFrom)->modify('+7 days')->format('Y-m-d'),
        ];
    }
}
